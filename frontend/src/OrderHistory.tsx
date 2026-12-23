import { useEffect, useState } from 'react'

type Order = {
  order_id: number
  created_at: string
  product_name: string
  seller: string
  price: number
  digital_key: string
}

export default function OrderHistory() {
  const [orders, setOrders] = useState<Order[]>([])
  const [error, setError] = useState('')

  useEffect(() => {
    fetch('/api/orders.php')
      .then(response => {
        if (!response.ok) throw new Error('Orders unavailable')
        return response.json()
      })
      .then(data => setOrders(data.orders))
      .catch(() => setError('Could not load orders'))
  }, [])

  return (
    <section>
      <h2>Order history</h2>
      {error && <p>{error}</p>}
      {orders.length === 0 && !error && <p>No orders yet</p>}
      {orders.map(order => (
        <article key={order.digital_key}>
          <h3>Order #{order.order_id}: {order.product_name}</h3>
          <p>{order.created_at} | {order.seller}</p>
          <p>€{order.price.toFixed(2)}</p>
          <p>Digital key: {order.digital_key}</p>
        </article>
      ))}
    </section>
  )
}