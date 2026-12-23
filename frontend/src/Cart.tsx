import { useEffect, useState } from 'react'

type Item = {
  id: number
  name: string
  platform: string
  seller: string
  price: number
}

type Receipt = {
  order_id: number
  total: number
  keys: { name: string; key: string }[]
}

export default function Cart() {
  const [ids, setIds] = useState<number[]>(() => {
    try {
      const saved = JSON.parse(localStorage.getItem('cart') || '[]')
      return Array.isArray(saved) ? saved.filter(Number.isInteger) : []
    } catch { return [] }
  })
  const [items, setItems] = useState<Item[]>([])
  const [total, setTotal] = useState(0)
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)
  const [receipt, setReceipt] = useState<Receipt | null>(null)

  useEffect(() => {
    fetch(`/api/cart.php?ids=${ids.join(',')}`)
      .then(response => {
        if (!response.ok) throw new Error('Cart request failed')
        return response.json()
      })
      .then(data => {
        setItems(data.items)
        setTotal(data.total)
      })
      .catch(() => setError('Could not load cart'))
  }, [ids])

  function remove(id: number) {
    const next = ids.filter(value => value !== id)
    localStorage.setItem('cart', JSON.stringify(next))
    setIds(next)
  }

  async function checkout() {
    setBusy(true)
    setError('')
    try {
      const response = await fetch('/api/orders.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ ids }),
      })
      const data = await response.json()
      if (!response.ok) throw new Error(data.error)
      setReceipt(data)
      localStorage.removeItem('cart')
      setIds([])
    } catch (error) {
      setError(error instanceof Error ? error.message : 'Checkout failed')
    } finally {
      setBusy(false)
    }
  }

  return (
    <main>
      <a href="/">Back to marketplace</a>{' | '}
      <a href="?view=account">My account</a>
      <h1>Shopping cart</h1>
      {error && <p>{error}</p>}
      {receipt ? (
        <section>
          <h2>Simulated payment successful!</h2>
          <p>Order #{receipt.order_id} | €{receipt.total.toFixed(2)}</p>
          {receipt.keys.map(item => (
            <p key={item.key}>{item.name}: {item.key}</p>
          ))}
        </section>
      ) : (
        <section>
          {items.length === 0 && <p>Your cart is empty</p>}
          {items.map(item => (
            <article key={item.id}>
              <h2>{item.name}</h2>
              <p>{item.platform} | {item.seller}</p>
              <p>€{item.price.toFixed(2)}</p>
              <button onClick={() => remove(item.id)} disabled={busy}>Remove</button>
            </article>
          ))}
          <h2>Total: €{total.toFixed(2)}</h2>
          <button onClick={checkout} disabled={busy || items.length === 0}>
            {busy ? 'Processing...' : 'Simulate payment'}
          </button>
          <p>Demo only. No real money is charged.</p>
        </section>
      )}
    </main>
  )
}