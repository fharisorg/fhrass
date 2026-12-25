import Vue from 'vue'
import VueRouter from 'vue-router'
import { getSession } from '@/auth/session'

Vue.use(VueRouter)

const router = new VueRouter({
  mode: 'history',
  base: process.env.BASE_URL,
  scrollBehavior() {
    return { x: 0, y: 0 }
  },
  routes: [
    {
      path: '/',
      name: 'home',
      component: () => import('@/views/Home.vue'),
      meta: {
        pageTitle: 'Home',
        breadcrumb: [
          {
            text: 'Home',
            active: true,
          },
        ],
      },
    },
    {
      path: '/books',
      name: 'books',
      component: () => import('@/views/Books.vue'),
      meta: {
        pageTitle: 'Books',
        breadcrumb: [
          {
            text: 'Books',
            active: true,
          },
        ],
      },
    },
    {
      path: '/recommendations',
      name: 'recommendations',
      component: () => import('@/views/Recommendations.vue'),
      meta: {
        pageTitle: 'Recommendations',
        breadcrumb: [
          {
            text: 'Recommendations',
            active: true,
          },
        ],
      },
    },
    {
      path: '/second-page',
      name: 'second-page',
      component: () => import('@/views/SecondPage.vue'),
      meta: {
        pageTitle: 'Second Page',
        breadcrumb: [
          {
            text: 'Second Page',
            active: true,
          },
        ],
      },
    },
    {
      path: '/login',
      name: 'login',
      component: () => import('@/views/Login.vue'),
      meta: {
        public: true,
        layout: 'full',
      },
    },
    {
      path: '/error-404',
      name: 'error-404',
      component: () => import('@/views/error/Error404.vue'),
      meta: {
        public: true,
        layout: 'full',
      },
    },
    {
      path: '*',
      redirect: 'error-404',
    },
  ],
})

// Every page needs a signed-in user unless its route has `meta.public`
router.beforeEach((to, from, next) => {
  const signedIn = !!getSession()
  if (!signedIn && !to.meta.public) return next({ name: 'login', query: { redirect: to.fullPath } })
  if (signedIn && to.name === 'login') return next({ name: 'recommendations' })
  return next()
})

// ? For splash screen
// Remove afterEach hook if you are not using splash screen
router.afterEach(() => {
  // Remove initial loading
  const appLoading = document.getElementById('loading-bg')
  if (appLoading) {
    appLoading.style.display = 'none'
  }
})

export default router
