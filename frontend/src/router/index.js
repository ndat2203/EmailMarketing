import { createRouter, createWebHistory } from 'vue-router'
import CampaignList from '../pages/campaigns/CampaignList.vue'
import CampaignCreate from '../pages/campaigns/CampaignCreate.vue'
import CampaignDetail from '../pages/campaigns/CampaignDetail.vue'

const routes = [
  {
    path: '/',
    redirect: '/campaigns'
  },
  {
    path: '/campaigns',
    name: 'CampaignList',
    component: CampaignList,
    meta: { title: 'Danh sách chiến dịch' }
  },
  {
    path: '/campaigns/create',
    name: 'CampaignCreate',
    component: CampaignCreate,
    meta: { title: 'Tạo chiến dịch mới' }
  },
  {
    path: '/campaigns/:id',
    name: 'CampaignDetail',
    component: CampaignDetail,
    meta: { title: 'Chi tiết chiến dịch' }
  }
]

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior() {
    return { top: 0 }
  }
})

router.afterEach((to) => {
  document.title = `${to.meta.title || 'Email Marketing'} – Email Marketing`
})

export default router
