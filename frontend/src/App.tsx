import { useEffect, useState } from 'react'
import Home from './Home'
import Auth from './Auth'
import Cart from './Cart'
import ProductDetails from './ProductDetails'

type Product = {
  id: number
  name: string
  platform: string
  region: string
  price: number
}

function Catalogue({ q }: { q: string }) {
  const params = new URLSearchParams(window.location.search)
  const [products, setProducts] = useState<Product[]>([])
  const [error, setError] = useState('')
  const [platform, setPlatform] = useState(params.get('platform') || '')
  const [region, setRegion] = useState('')
  const [sort, setSort] = useState('')

  useEffect(() => {
    const controller = new AbortController()
    const filters = new URLSearchParams({ q, platform, region, sort })
    setError('')
    fetch(`/api/products.php?${filters}`, { signal: controller.signal })
      .then(res => {
        if (!res.ok) throw new Error('Request failed')
        return res.json()
      })
      .then(setProducts)
      .catch(error => {
        if (error.name !== 'AbortError') setError('Could not load products')
      })
    return () => controller.abort()
  }, [q, platform, region, sort])

  return (
    <main>
      <h1>All games</h1>
      <div className="filters">
        <select value={platform} onChange={e => setPlatform(e.target.value)}>
          <option value="">All platforms</option>
          <option>PC</option>
          <option>Xbox</option>
          <option>PlayStation</option>
        </select>
        <select value={region} onChange={e => setRegion(e.target.value)}>
          <option value="">All regions</option>
          <option>Global</option>
          <option>Europe</option>
        </select>
        <select value={sort} onChange={e => setSort(e.target.value)}>
          <option value="">Default order</option>
          <option value="price-low">Lowest price</option>
          <option value="price-high">Highest price</option>
        </select>
      </div>
      {error && <p>{error}</p>}
      {!error && products.length === 0 && <p>No games found</p>}
      <div className="game-grid">
        {products.map(product => (
          <article key={product.id}>
            <h2><a href={`?product=${product.id}`}>{product.name}</a></h2>
            <p>{product.platform} | {product.region}</p>
            <p>€{product.price.toFixed(2)}</p>
          </article>
        ))}
      </div>
    </main>
  )
}

function App() {
  const params = new URLSearchParams(window.location.search)
  const [q, setQ] = useState(params.get('q') || '')
  const productId = params.get('product')
  const view = params.get('view')

  return (
    <>
      <header className="site-header">
        <a href="/">Game Marketplace</a>
        <form action="/" method="get" className="search-form">
          <input type="hidden" name="view" value="store" />
          <input name="q" placeholder="Search games" value={q}
            onChange={e => setQ(e.target.value)} />
          <button type="submit">Search</button>
        </form>
        <nav>
          <a href="?view=store">All games</a>{' | '}
          <a href="?view=account">My account</a>{' | '}
          <a href="?view=cart">Cart</a>
        </nav>
      </header>
      {productId ? <ProductDetails id={productId} /> :
        view === 'account' ? <Auth /> :
        view === 'cart' ? <Cart /> :
        view === 'store' ? <Catalogue q={q} /> : <Home />}
    </>
  )
}

export default App