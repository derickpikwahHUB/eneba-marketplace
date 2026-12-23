import OrderHistory from './OrderHistory'
import { useEffect, useState } from 'react'
import type { FormEvent } from 'react'

type User = { id: number; email: string }

export default function Auth() {
  const [user, setUser] = useState<User | null>(null)
  const [mode, setMode] = useState('register')
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [error, setError] = useState('')

  useEffect(() => {
    fetch('/api/auth.php?action=me')
      .then(r => r.json())
      .then(data => setUser(data.user))
      .catch(() => setError('Could not check login'))
  }, [])

  async function submit(event: FormEvent) {
    event.preventDefault()
    setError('')
    try {
      const response = await fetch(`/api/auth.php?action=${mode}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email, password }),
      })
      const data = await response.json()
      if (!response.ok) throw new Error(data.error)
      setUser(data.user)
      setPassword('')
    } catch (error) {
      setError(error instanceof Error ? error.message : 'Something went wrong')
    }
  }

  async function logout() {
    try {
      const response = await fetch('/api/auth.php?action=logout', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: '{}',
      })
      if (!response.ok) throw new Error('Could not log out')
      setUser(null)
    } catch {
      setError('Could not log out')
    }
  }

  return (
    <main>
      <a href="/">Back to marketplace</a>
      <h1>My account</h1>
      {error && <p>{error}</p>}
      {user ? (
        <section>
          <p>Signed in as {user.email}</p>
          <button onClick={logout}>Log out</button>
          <OrderHistory />
        </section>
      ) : (
        <form onSubmit={submit}>
          <h2>{mode === 'register' ? 'Register' : 'Log in'}</h2>
          <input type="email" placeholder="Email" value={email}
            onChange={e => setEmail(e.target.value)} required />
          <input type="password" placeholder="Password" value={password}
            onChange={e => setPassword(e.target.value)} minLength={8} required />
          <button type="submit">{mode === 'register' ? 'Create account' : 'Log in'}</button>
          <button type="button" onClick={() => setMode(mode === 'register' ? 'login' : 'register')}>
            Switch to {mode === 'register' ? 'login' : 'register'}
          </button>
        </form>
      )}
    </main>
  )
}