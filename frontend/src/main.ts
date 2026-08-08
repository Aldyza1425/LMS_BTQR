import { createApp } from 'vue'
import { createPinia } from 'pinia'
import App from './App.vue'
import router from './router'
import scrollAnimate from './directives/scrollAnimate'
import './style.css'

const app = createApp(App)

app.use(createPinia())
app.use(router)
app.directive('animate', scrollAnimate)

app.mount('#app')
