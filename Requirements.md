# Proyecto Mercadi-yos

## Requerimientos técnicos

- Java 21 (Spring Boot)
- React
- PostgreSQL 16
- Redis (carrito de compras y códigos de verificación)

## Definición del proyecto

**Mercadi-yos** es una plataforma de comercio comunitario enfocada en visibilizar y facilitar pedidos a negocios locales — principalmente de comida — que hoy no tienen forma de vender en línea. El objetivo inicial no es la monetización sino dar alcance digital a negocios pequeños dentro de una comunidad delimitada (colonia/zona). Es posible que a futuro se cargue un costo por el servicio, pero no es prioridad en esta etapa.

El sistema conecta dos roles:

- **Proveedor**: gestiona su negocio, sucursales, catálogo de productos y pedidos recibidos.
- **Cliente**: descubre negocios cercanos, arma su pedido y lo solicita.

La cobertura por zona/código postal y el costo de envío son configurables por sucursal. El enfoque inicial son los negocios de comida, con miras a expandirse a cualquier tipo de negocio.

Inicialmente los pagos únicamente se manejan en efectivo o con transferencia bancaria; posteriormente se podrían agregar pagos en línea.

### Flujo de registro y acceso

El usuario se registra con correo (validado con código) o con teléfono (validado con código de verificación) y con contraseña.

Una vez registrado, el cliente ve filtros por tipo de servicio seguidos de un catálogo de negocios abiertos, con imágenes que los identifiquen fácilmente. Al seleccionar un negocio entra a su perfil - menú/catálogo.

## Roles

- Proveedor
- Cliente

## Parámetros

- Entregas a domicilio
- Devolución de pedidos
- Autorizar pedidos automáticamente
- Recibir pedidos programados

## Limitaciones

- El negocio únicamente puede crear 100 productos

## Funcionalidades

- Login (Administradores/Clientes) por código de verificación
- Pasarela de pagos
- Perfil (Admin/Cliente)
- Lista de negocios
- Catálogo de productos
- Carrito (Redis)
- Productos
- Costo
- Solicitar / seguimiento de pedido

## Información registrada

Convenciones generales: PK `BIGSERIAL`, FK `BIGINT`, timestamps `TIMESTAMPTZ`, montos `NUMERIC(10,2)`, banderas activo/inactivo como `estatus CHAR(1) DEFAULT 'A'` (`A`: Activo, `I`: Inactivo) salvo que se indique otro dominio de valores.

### Sistema

#### sistem_personas

| Campo | Tipo | Notas |
|---|---|---|
| id_persona | BIGSERIAL | PK |
| nombre | VARCHAR(100) | NOT NULL |
| apellido_paterno | VARCHAR(100) | |
| apellido_materno | VARCHAR(100) | |
| sexo | CHAR(1) | M / F / O |
| telefono | VARCHAR(15) | UNIQUE (parcial, permite NULL) |
| correo | VARCHAR(150) | UNIQUE (parcial, permite NULL) |
| fecha_nacimiento | DATE | |
| fecha_creacion | TIMESTAMPTZ | NOT NULL DEFAULT now() |
| fecha_actualizacion | TIMESTAMPTZ | |
| estatus | CHAR(1) | DEFAULT 'A' |

#### sistem_negocios

| Campo | Tipo | Notas |
|---|---|---|
| id_negocio | BIGSERIAL | PK |
| nombre | VARCHAR(150) | NOT NULL |
| id_tipo_negocio | BIGINT | FK → catalo_tipos_negocio, NOT NULL |
| descripcion | TEXT | |
| slug | VARCHAR(160) | UNIQUE NOT NULL |
| logo_url | TEXT | |
| fecha_creacion | TIMESTAMPTZ | NOT NULL DEFAULT now() |
| fecha_actualizacion | TIMESTAMPTZ | |
| estatus | CHAR(1) | DEFAULT 'A' |

#### sistem_sucursales

| Campo | Tipo | Notas |
|---|---|---|
| id_sucursal | BIGSERIAL | PK |
| id_negocio | BIGINT | FK → sistem_negocios, NOT NULL |
| nombre | VARCHAR(150) | NOT NULL |
| horario | JSONB | horario semanal estructurado |
| direccion | TEXT | NOT NULL |
| telefono | VARCHAR(15) | |
| latitud | NUMERIC(9,6) | o `geography(Point,4326)` si se adopta PostGIS |
| longitud | NUMERIC(9,6) | idem |
| codigo_postal | VARCHAR(10) | |
| fecha_creacion | TIMESTAMPTZ | NOT NULL DEFAULT now() |
| fecha_actualizacion | TIMESTAMPTZ | |
| estatus | CHAR(1) | DEFAULT 'A' |

#### sistem_negocios_usuarios

| Campo | Tipo | Notas |
|---|---|---|
| id_negocio_usuario | BIGSERIAL | PK |
| id_negocio | BIGINT | FK → sistem_negocios, NOT NULL |
| id_usuario | BIGINT | FK → auth_usuarios, NOT NULL |
| id_rol | BIGINT | FK → auth_roles, NOT NULL |
| fecha_creacion | TIMESTAMPTZ | NOT NULL DEFAULT now() |
| estatus | CHAR(1) | DEFAULT 'A' |

> `UNIQUE (id_negocio, id_usuario, id_rol)`

> Los 4 parámetros configurables del negocio (`entrega_domicilio`, `acepta_devoluciones`, `autoriza_pedidos_automaticamente`, `acepta_pedidos_programados`) se modelan como columnas fijas en `negocio_sucursal_configuracion`, no como EAV — al ser un conjunto pequeño y conocido, columnas tipadas son más simples que una tabla `sistem_negocios_parametros`/`catalo_parametros` genérica.

### Administración

#### Pedidos

**pedido_pedidos**

| Campo | Tipo | Notas |
|---|---|---|
| id_pedido | BIGSERIAL | PK |
| id_negocio | BIGINT | FK → sistem_negocios, NOT NULL |
| id_sucursal | BIGINT | FK → sistem_sucursales, NOT NULL |
| id_usuario | BIGINT | FK → auth_usuarios (cliente), NOT NULL |
| id_forma_pago | BIGINT | FK → catalo_formas_pago |
| estatus_pedido | CHAR(1) | S: Solicitado, C: Confirmado, P: Preparando, T: Tránsito, E: Entregado, X: Cancelado |
| subtotal | NUMERIC(10,2) | NOT NULL |
| costo_envio | NUMERIC(10,2) | DEFAULT 0 |
| descuento | NUMERIC(10,2) | DEFAULT 0 |
| total | NUMERIC(10,2) | NOT NULL |
| tipo_entrega | CHAR(1) | D: Domicilio, R: Recoger en sucursal |
| fecha_programada | TIMESTAMPTZ | |
| direccion_entrega | TEXT | |
| codigo_postal | VARCHAR(10) | |
| latitud | NUMERIC(9,6) | |
| longitud | NUMERIC(9,6) | |
| fecha_creacion | TIMESTAMPTZ | NOT NULL DEFAULT now() |
| fecha_actualizacion | TIMESTAMPTZ | |

**pedido_pedidos_detalle**

| Campo | Tipo | Notas |
|---|---|---|
| id_pedido_detalle | BIGSERIAL | PK |
| id_pedido | BIGINT | FK → pedido_pedidos, NOT NULL |
| id_producto | BIGINT | FK → produc_productos, NOT NULL |
| cantidad | SMALLINT | NOT NULL CHECK (cantidad > 0) |
| precio_unitario | NUMERIC(10,2) | NOT NULL |
| subtotal | NUMERIC(10,2) | NOT NULL |

> Se retiran `fecha_pedido`/`fecha_entrega` de esta tabla por ser redundantes — la fecha de creación vive en `pedido_pedidos.fecha_creacion` y la fecha real de entrega en `pedido_estatus_historial`.

**pedido_estatus_historial**

| Campo | Tipo | Notas |
|---|---|---|
| id_historial | BIGSERIAL | PK |
| id_pedido | BIGINT | FK → pedido_pedidos, NOT NULL |
| estatus_pedido | CHAR(1) | mismo dominio que pedido_pedidos.estatus_pedido |
| comentario | TEXT | |
| id_usuario_cambio | BIGINT | FK → auth_usuarios |
| fecha_creacion | TIMESTAMPTZ | NOT NULL DEFAULT now() |

**pedido_pagos**

| Campo | Tipo | Notas |
|---|---|---|
| id_pago | BIGSERIAL | PK |
| id_pedido | BIGINT | FK → pedido_pedidos, NOT NULL |
| id_forma_pago | BIGINT | FK → catalo_formas_pago, NOT NULL |
| monto | NUMERIC(10,2) | NOT NULL |
| estatus_pago | CHAR(1) | P: Pendiente, A: Aprobado, R: Rechazado, D: Devuelto |
| referencia | VARCHAR(100) | folio de transferencia o de pasarela (según forma de pago) |
| fecha_creacion | TIMESTAMPTZ | NOT NULL DEFAULT now() |
| fecha_actualizacion | TIMESTAMPTZ | |

> `id_forma_pago` debe pertenecer a las formas de pago habilitadas por el negocio en `negocio_formas_pago`.

**pedido_devoluciones**

| Campo | Tipo | Notas |
|---|---|---|
| id_devolucion | BIGSERIAL | PK |
| id_pedido | BIGINT | FK → pedido_pedidos, NOT NULL |
| motivo | TEXT | NOT NULL |
| estatus_devolucion | CHAR(1) | S: Solicitada, A: Aprobada, R: Rechazada, C: Completada |
| monto_reembolso | NUMERIC(10,2) | |
| id_usuario_solicito | BIGINT | FK → auth_usuarios, NOT NULL |
| fecha_creacion | TIMESTAMPTZ | NOT NULL DEFAULT now() |
| fecha_actualizacion | TIMESTAMPTZ | |

> Solo aplica si `negocio_sucursal_configuracion.acepta_devoluciones` está en `true` para esa sucursal.

#### Productos

**produc_productos**

| Campo | Tipo | Notas |
|---|---|---|
| id_producto | BIGSERIAL | PK |
| id_negocio | BIGINT | FK → sistem_negocios, NOT NULL |
| id_categoria | BIGINT | FK → produc_categorias |
| nombre | VARCHAR(150) | NOT NULL |
| descripcion | TEXT | |
| codigo | VARCHAR(50) | SKU interno del negocio |
| fecha_creacion | TIMESTAMPTZ | NOT NULL DEFAULT now() |
| fecha_actualizacion | TIMESTAMPTZ | |
| estatus | CHAR(1) | DEFAULT 'A' |

> `UNIQUE (id_negocio, codigo)`. Límite de 100 registros activos por `id_negocio` — reforzar con un trigger `BEFORE INSERT` además de la validación en el backend.

**produc_sucursal_productos**

| Campo | Tipo | Notas |
|---|---|---|
| id_suc_produc | BIGSERIAL | PK |
| id_sucursal | BIGINT | FK → sistem_sucursales, NOT NULL |
| id_producto | BIGINT | FK → produc_productos, NOT NULL |
| precio | NUMERIC(10,2) | NOT NULL |
| disponible | BOOLEAN | NOT NULL DEFAULT true |

> `UNIQUE (id_sucursal, id_producto)`

**produc_categorias**

| Campo | Tipo | Notas |
|---|---|---|
| id_categoria | BIGSERIAL | PK |
| id_negocio | BIGINT | FK → sistem_negocios, NOT NULL |
| nombre | VARCHAR(100) | NOT NULL |
| orden | SMALLINT | DEFAULT 0 |
| imagen_url | TEXT | |
| fecha_creacion | TIMESTAMPTZ | NOT NULL DEFAULT now() |
| fecha_actualizacion | TIMESTAMPTZ | |
| estatus | CHAR(1) | DEFAULT 'A' |

**produc_precios_opciones**

| Campo | Tipo | Notas |
|---|---|---|
| id_precio_opc | BIGSERIAL | PK |
| id_producto | BIGINT | FK → produc_productos, NOT NULL |
| nombre | VARCHAR(100) | NOT NULL |
| precio_adicional | NUMERIC(10,2) | NOT NULL DEFAULT 0 |

**produc_imagenes**

| Campo | Tipo | Notas |
|---|---|---|
| id_imagen | BIGSERIAL | PK |
| id_producto | BIGINT | FK → produc_productos, NOT NULL |
| url | TEXT | NOT NULL |
| orden | SMALLINT | DEFAULT 0 |
| fecha_creacion | TIMESTAMPTZ | NOT NULL DEFAULT now() |

#### Catálogos

**catalo_formas_pago**

| Campo | Tipo | Notas |
|---|---|---|
| id_forma_pago | BIGSERIAL | PK |
| clave | VARCHAR(20) | UNIQUE NOT NULL |
| nombre | VARCHAR(50) | NOT NULL |
| fecha_creacion | TIMESTAMPTZ | NOT NULL DEFAULT now() |
| fecha_actualizacion | TIMESTAMPTZ | |
| estatus | CHAR(1) | DEFAULT 'A' |

**catalo_unidades_medida**

| Campo | Tipo | Notas |
|---|---|---|
| id_unidad_med | BIGSERIAL | PK |
| clave | VARCHAR(10) | UNIQUE NOT NULL |
| nombre | VARCHAR(50) | NOT NULL |
| fecha_creacion | TIMESTAMPTZ | NOT NULL DEFAULT now() |
| fecha_actualizacion | TIMESTAMPTZ | |
| estatus | CHAR(1) | DEFAULT 'A' |

**catalo_zonas**

| Campo | Tipo | Notas |
|---|---|---|
| id_zona | BIGSERIAL | PK |
| nombre | VARCHAR(100) | NOT NULL |
| codigo_postal | VARCHAR(10) | NOT NULL |
| fecha_creacion | TIMESTAMPTZ | NOT NULL DEFAULT now() |
| fecha_actualizacion | TIMESTAMPTZ | |
| estatus | CHAR(1) | DEFAULT 'A' |

**catalo_tipos_negocio**

| Campo | Tipo | Notas |
|---|---|---|
| id_tipo_negocio | BIGSERIAL | PK |
| nombre | VARCHAR(100) | UNIQUE NOT NULL |
| fecha_creacion | TIMESTAMPTZ | NOT NULL DEFAULT now() |
| fecha_actualizacion | TIMESTAMPTZ | |
| estatus | CHAR(1) | DEFAULT 'A' |

**catalo_parametros**

| Campo | Tipo | Notas |
|---|---|---|
| id_parametro | BIGSERIAL | PK |
| clave | VARCHAR(50) | UNIQUE NOT NULL |
| nombre | VARCHAR(100) | NOT NULL |
| tipo_valor | CHAR(1) | B: Booleano, N: Numérico, T: Texto — guía al backend cómo castear `valor` |
| valor_default | VARCHAR(50) | |
| fecha_creacion | TIMESTAMPTZ | NOT NULL DEFAULT now() |
| fecha_actualizacion | TIMESTAMPTZ | |
| estatus | CHAR(1) | DEFAULT 'A' |

> Catálogo abierto para parámetros configurables por sucursal a futuro, sin necesitar nuevas columnas/migraciones — ver `sucursal_parametros`.

#### Auth

**auth_usuarios**

| Campo | Tipo | Notas |
|---|---|---|
| id_usuario | BIGSERIAL | PK |
| id_persona | BIGINT | FK → sistem_personas, UNIQUE NOT NULL |
| usuario | VARCHAR(50) | UNIQUE — evaluar si sigue siendo necesario dado que el login es por correo/teléfono |
| contraseña | VARCHAR(255) | NOT NULL, hash (bcrypt/argon2) |
| verificado | BOOLEAN | NOT NULL DEFAULT false |
| fecha_creacion | TIMESTAMPTZ | NOT NULL DEFAULT now() |
| fecha_actualizacion | TIMESTAMPTZ | |
| estatus | CHAR(1) | DEFAULT 'A' |

**auth_roles**

| Campo | Tipo | Notas |
|---|---|---|
| id_rol | BIGSERIAL | PK |
| codigo | VARCHAR(20) | UNIQUE NOT NULL |
| nombre | VARCHAR(50) | NOT NULL |
| descripcion | TEXT | |
| fecha_creacion | TIMESTAMPTZ | NOT NULL DEFAULT now() |
| fecha_actualizacion | TIMESTAMPTZ | |
| estatus | CHAR(1) | DEFAULT 'A' |

**auth_usuario_roles**

| Campo | Tipo | Notas |
|---|---|---|
| id_usuario_roles | BIGSERIAL | PK |
| id_usuario | BIGINT | FK → auth_usuarios, NOT NULL |
| id_rol | BIGINT | FK → auth_roles, NOT NULL |

> `UNIQUE (id_usuario, id_rol)`

**auth_sesiones**

| Campo | Tipo | Notas |
|---|---|---|
| id_sesion | BIGSERIAL | PK |
| id_usuario | BIGINT | FK → auth_usuarios, NOT NULL |
| refresh_token_hash | VARCHAR(255) | NOT NULL |
| dispositivo | VARCHAR(150) | user-agent o identificador de app |
| revocado | BOOLEAN | NOT NULL DEFAULT false |
| fecha_expiracion | TIMESTAMPTZ | NOT NULL |
| fecha_creacion | TIMESTAMPTZ | NOT NULL DEFAULT now() |

> Permite revocar sesiones (logout en todos los dispositivos, rotación de refresh token) ahora que el login incluye contraseña.

#### Negocio

**negocio_formas_pago**

| Campo | Tipo | Notas |
|---|---|---|
| id_negocio_forma_pago | BIGSERIAL | PK |
| id_negocio | BIGINT | FK → sistem_negocios, NOT NULL |
| id_forma_pago | BIGINT | FK → catalo_formas_pago, NOT NULL |

> `UNIQUE (id_negocio, id_forma_pago)`. Define qué formas de pago acepta cada negocio (no todos aceptan las mismas).

**negocio_sucursal_configuracion**

| Campo | Tipo | Notas |
|---|---|---|
| id_sucursal_config | BIGSERIAL | PK |
| id_sucursal | BIGINT | FK → sistem_sucursales, UNIQUE NOT NULL |
| acepta_pedidos | BOOLEAN | NOT NULL DEFAULT true |
| entrega_domicilio | BOOLEAN | NOT NULL DEFAULT false |
| acepta_devoluciones | BOOLEAN | NOT NULL DEFAULT false |
| costo_envio | NUMERIC(10,2) | DEFAULT 0 |
| pedido_minimo | NUMERIC(10,2) | DEFAULT 0 |
| autoriza_pedidos_automaticamente | BOOLEAN | NOT NULL DEFAULT false |
| acepta_pedidos_programados | BOOLEAN | NOT NULL DEFAULT false |
| fecha_creacion | TIMESTAMPTZ | NOT NULL DEFAULT now() |
| fecha_actualizacion | TIMESTAMPTZ | |

> Se retira `radio_entrega_km`: la cobertura se resuelve por zona/código postal (`negocio_sucursal_zonas`), consistente con la definición del proyecto, en vez de un radio circular.

**sucursal_parametros**

| Campo | Tipo | Notas |
|---|---|---|
| id_sucursal_param | BIGSERIAL | PK |
| id_sucursal | BIGINT | FK → sistem_sucursales, NOT NULL |
| id_parametro | BIGINT | FK → catalo_parametros, NOT NULL |
| valor | VARCHAR(50) | ej. `'true'`/`'false'` para booleanos, según `catalo_parametros.tipo_valor` |
| fecha_creacion | TIMESTAMPTZ | NOT NULL DEFAULT now() |
| fecha_actualizacion | TIMESTAMPTZ | |

> `UNIQUE (id_sucursal, id_parametro)`. Si la sucursal no tiene fila para un parámetro, el backend usa `catalo_parametros.valor_default`. Complementa (no reemplaza) las columnas ya tipadas de `negocio_sucursal_configuracion` — se usa para parámetros nuevos que se agreguen a futuro sin requerir migraciones.

**negocio_sucursal_zonas**

| Campo | Tipo | Notas |
|---|---|---|
| id_sucursal_zona | BIGSERIAL | PK |
| id_sucursal | BIGINT | FK → sistem_sucursales, NOT NULL |
| id_zona | BIGINT | FK → catalo_zonas, NOT NULL |

> `UNIQUE (id_sucursal, id_zona)`. Una sucursal cubre una o varias zonas/códigos postales; al hacer checkout se valida que el `codigo_postal` del pedido pertenezca a alguna zona cubierta por la sucursal.

**clien_direcciones**

| Campo | Tipo | Notas |
|---|---|---|
| id_direccion | BIGSERIAL | PK |
| id_usuario | BIGINT | FK → auth_usuarios, NOT NULL |
| alias | VARCHAR(50) | |
| calle | VARCHAR(150) | NOT NULL |
| numero_exterior | VARCHAR(10) | |
| numero_interior | VARCHAR(10) | |
| colonia | VARCHAR(100) | |
| codigo_postal | VARCHAR(10) | |
| ciudad | VARCHAR(100) | |
| estado | VARCHAR(100) | |
| referencias | TEXT | |
| latitud | NUMERIC(9,6) | |
| longitud | NUMERIC(9,6) | |
| es_principal | BOOLEAN | NOT NULL DEFAULT false |
| estatus | CHAR(1) | DEFAULT 'A' |
| fecha_creacion | TIMESTAMPTZ | NOT NULL DEFAULT now() |
| fecha_actualizacion | TIMESTAMPTZ | |

**negocio_resenas**

| Campo | Tipo | Notas |
|---|---|---|
| id_resena | BIGSERIAL | PK |
| id_pedido | BIGINT | FK → pedido_pedidos, UNIQUE |
| id_negocio | BIGINT | FK → sistem_negocios, NOT NULL |
| id_usuario | BIGINT | FK → auth_usuarios, NOT NULL |
| calificacion | SMALLINT | NOT NULL CHECK (calificacion BETWEEN 1 AND 5) |
| comentario | TEXT | |
| fecha_creacion | TIMESTAMPTZ | NOT NULL DEFAULT now() |

> Atada 1:1 a `id_pedido` (UNIQUE) para permitir reseñar solo pedidos entregados y evitar reseñas falsas.

**notif_dispositivos**

| Campo | Tipo | Notas |
|---|---|---|
| id_dispositivo | BIGSERIAL | PK |
| id_usuario | BIGINT | FK → auth_usuarios, NOT NULL |
| push_token | VARCHAR(255) | NOT NULL |
| plataforma | CHAR(1) | A: Android, I: iOS, W: Web |
| activo | BOOLEAN | NOT NULL DEFAULT true |
| fecha_creacion | TIMESTAMPTZ | NOT NULL DEFAULT now() |
| fecha_actualizacion | TIMESTAMPTZ | |

> `UNIQUE (push_token)`. Notifica al proveedor de pedidos nuevos y al cliente de cambios de estatus (`pedido_estatus_historial`).

## Arquitectura del carrito (Redis)

El carrito es información efímera, de alta escritura/lectura, sin necesidad de persistencia relacional hasta el checkout — Postgres sería overhead innecesario. Se propone modelarlo directamente en Redis, sin tabla `cart_items` en la base relacional.

**Estructura de clave**

```
cart:{id_usuario}:{id_negocio}  →  Hash
  campo: id_producto[:id_opcion]
  valor: { "cantidad": N, "precio_unitario_snapshot": X }
```

- Un carrito activo por negocio y usuario: evita mezclar productos de negocios distintos, coherente con que cada `pedido_pedidos` pertenece a un solo `id_negocio`.
- **Snapshot de precio** al agregar el producto: evita que un cambio de precio del negocio altere un carrito ya armado; se revalida contra `produc_sucursal_productos` en el checkout.
- **TTL**: `EXPIRE` de 24–48h de inactividad al tocar el carrito — elimina canastas abandonadas sin necesitar un job de limpieza.
- **Checkout**: se lee el Hash completo, se revalida disponibilidad/precio contra Postgres, se crea `pedido_pedidos` + `pedido_pedidos_detalle` en una transacción, y se hace `DEL` de la clave en Redis.
- **Multi-dispositivo**: al ser clave por `id_usuario`, el carrito persiste entre sesiones sin lógica adicional.

**Códigos de verificación** también viven completamente en Redis, sin tabla en Postgres:

```
verify:{canal}:{correo_o_telefono}  →  String/Hash
  valor: { "codigo": "123456", "intentos": 0 }
  TTL: 5–10 min
```

Al ser de vida más corta que el carrito, no amerita persistencia relacional ni job de limpieza — el propio TTL de Redis lo expira.
</content>
</invoke>
