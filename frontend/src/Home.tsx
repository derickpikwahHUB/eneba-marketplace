import { useEffect, useState } from 'react'

type HomeData = {
  banner: { title: string; subtitle: string; product_id: number }
  deals: { id: number; name: string; platform: string; region: string; price: number }[]
  platforms: { platform: string; total: number }[]
}

export default function Home() {
  const [data, setData] = useState<HomeData | null>(null)
  const [error, setError] = useState('')

  useEffect(() => {
    fetch('/api/homepage.php')
      .then(res => {
        if (!res.ok) throw new Error('Request failed')
        return res.json()
      })
      .then(setData)
      .catch(() => setError('Could not load homepage'))
  }, [])

  if (error) return <p>{error}</p>
  if (!data) return <p>Loading...</p>

  return (
    <main>
      <section className="hero">
        <h1>{data.banner.title}</h1>
        <p>{data.banner.subtitle}</p>
        <a href={`?product=${data.banner.product_id}`}>Explore game</a>
      </section>
      <section>
        <h2>Best deals</h2>
        <div className="game-grid">
          {data.deals.map(game => (
            <article key={game.id}>
              <h3><a href={`?product=${game.id}`}>{game.name}</a></h3>
              <p>{game.platform} | {game.region}</p>
              <p>€{game.price.toFixed(2)}</p>
            </article>
          ))}
        </div>
      </section>
      <section>
        <h2>Browse by platform</h2>
        {data.platforms.map(item => (
          <p key={item.platform}>
            <a href={`?view=store&platform=${encodeURIComponent(item.platform)}`}>
              {item.platform} ({item.total})
            </a>
          </p>
        ))}
      </section>
      <a href="?view=store">View all games</a>
    </main>
  )
}