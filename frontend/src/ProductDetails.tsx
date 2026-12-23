import { useEffect, useState } from 'react'

type Offer = {
  id: number
  seller: string
  price: number
}

type Detail = {
  id: number
  name: string
  platform: string
  region: string
  offers: Offer[]
}

export default function ProductDetails({ id }: { id: string }) {
  const [product, setProduct] = useState<Detail | null>(null)
  const [error, setError] = useState('')

  useEffect(() => {
    fetch(`/api/product.php?id=${encodeURIComponent(id)}`)
      .then(response => {
        if (!response.ok) throw new Error('Product not found')
        return response.json()
      })
      .then(setProduct)
      .catch(() => setError('Could not load product'))
  }, [id])

  return (
    <main>
      <a href="/">Back to marketplace</a>
      {error && <p>{error}</p>}
      {!product && !error && <p>Loading...</p>}
      {product && (
        <section>
          <h1>{product.name}</h1>
          <p>{product.platform} | {product.region}</p>
          <h2>Seller offers</h2>
          {product.offers.map(offer => (
            <article key={offer.id}>
              <h3>{offer.seller}</h3>
              <p>€{offer.price.toFixed(2)}</p>
              <button onClick={() => {
  const cart: number[] = JSON.parse(localStorage.getItem('cart') || '[]')
  if (!cart.includes(offer.id)) cart.push(offer.id)
  localStorage.setItem('cart', JSON.stringify(cart))
  window.location.href = '/?view=cart'
}}>Add to cart</button>
            </article>
          ))}
        </section>
      )}
    </main>
  )
}