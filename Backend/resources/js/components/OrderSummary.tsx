type Item = {
    nombre: string;
    cantidad: number;
    subtotal: number;
};

type Props = {
    items: Item[];
    total: number;
};

export default function OrderSummary({ items, total }: Props) {
    return (
        <div className="checkout-summary">
            {items.map((item, index) => (
                <div key={`${item.nombre}-${index}`} className="checkout-line">
                    <span>
                        {item.cantidad}× {item.nombre}
                    </span>
                    <span>${Number(item.subtotal).toFixed(2)}</span>
                </div>
            ))}
            <div className="checkout-line checkout-total">
                <span>Total</span>
                <span>${Number(total).toFixed(2)}</span>
            </div>
        </div>
    );
}
