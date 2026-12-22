import EmailSection from '../components/EmailSection/EmailSection.vue'
import LanguageSection from '../components/LanguageSection/LanguageSection.vue'
import { createSettingsApp } from '../utils/createSettingsApp.js'

createSettingsApp(EmailSection).mount('#vue-email-section')
createSettingsApp(LanguageSection).mount('#vue-language-section')
