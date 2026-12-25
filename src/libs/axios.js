import Vue from 'vue'

// axios
import axios from 'axios'
import router from '@/router'
import { getSession, clearSession } from '@/auth/session'

const axiosIns = axios.create({
  // In development, vue.config.js proxies /api to the Laravel server
  baseURL: process.env.VUE_APP_API_URL || '/api',
  headers: { Accept: 'application/json' },
})

axiosIns.interceptors.request.use(config => {
  const session = getSession()
  // eslint-disable-next-line no-param-reassign
  if (session) config.headers.Authorization = `Bearer ${session.token}`
  return config
})

// An expired or revoked token sends the user back to the login page
axiosIns.interceptors.response.use(
  response => response,
  error => {
    if (error.response && error.response.status === 401) {
      clearSession()
      if (router.currentRoute.name !== 'login') {
        router.push({ name: 'login', query: { redirect: router.currentRoute.fullPath } }).catch(() => {})
      }
    }
    return Promise.reject(error)
  },
)

Vue.prototype.$http = axiosIns

export default axiosIns
