import Cookies from 'js-cookie'

const TokenKey = 'Pg-Admin-Token'

export function getToken() {
  return Cookies.get(TokenKey)
}

export function setToken(token) {
  return Cookies.set(TokenKey, token, { secure: true, sameSite: 'Strict' })
}

export function removeToken() {
  return Cookies.remove(TokenKey)
}
