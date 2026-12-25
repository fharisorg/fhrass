// Stores the signed-in user and API token.
// "Remember me" keeps them in localStorage; otherwise they last until the tab closes.
const KEY = 'session'

export function getSession() {
  try {
    return JSON.parse(sessionStorage.getItem(KEY) || localStorage.getItem(KEY))
  } catch (e) {
    return null
  }
}

export function clearSession() {
  sessionStorage.removeItem(KEY)
  localStorage.removeItem(KEY)
}

export function saveSession({ token, user }, remember) {
  clearSession()
  const storage = remember ? localStorage : sessionStorage
  storage.setItem(KEY, JSON.stringify({ token, user }))
}
