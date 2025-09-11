import './bootstrap';

import { createApp } from 'vue';

// Import the root component
import CreatePost from './pages/CreatePost.vue';

// Create the Vue application
const app = createApp(CreatePost);

// Mount the application to the element with id "app"
app.mount('#app');
