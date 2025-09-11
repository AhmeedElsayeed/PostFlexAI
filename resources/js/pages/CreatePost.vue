<template>
  <div class="max-w-2xl mx-auto p-8">
    <h1 class="text-2xl font-bold mb-6">Create a New Post</h1>

    <div class="bg-white p-6 rounded-lg shadow-md">
      <form @submit.prevent="submitPost">
        <!-- Post Content Textarea -->
        <div class="mb-4">
          <label for="post-content" class="block text-sm font-medium text-gray-700 mb-2">Post Content</label>
          <textarea
            id="post-content"
            v-model="postContent"
            rows="6"
            class="w-full px-3 py-2 text-gray-700 border rounded-lg focus:outline-none focus:border-blue-500"
            placeholder="What's on your mind?"
          ></textarea>
        </div>

        <!-- Action Buttons -->
        <div class="flex items-center justify-between">
          <button
            type="button"
            @click="importFromShopify"
            class="px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:ring-opacity-50"
          >
            Import from Shopify
          </button>

          <button
            type="submit"
            class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-opacity-50"
          >
            Create Post
          </button>
        </div>
      </form>
    </div>

    <!-- Shopify Products Modal (hidden by default) -->
    <div v-if="showShopifyModal" class="fixed inset-0 bg-gray-800 bg-opacity-75 flex items-center justify-center z-50">
      <div class="bg-white rounded-lg shadow-xl p-6 w-1/2 max-h-[80vh] flex flex-col">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-xl font-bold">Select a Product to Import</h2>
            <button @click="closeShopifyModal" class="text-gray-500 hover:text-gray-800">&times;</button>
        </div>

        <div class="overflow-y-auto">
          <div v-if="loadingProducts" class="text-center">Loading...</div>
          <div v-else-if="shopifyProducts.length === 0" class="text-center text-gray-500">No products found.</div>
          <ul v-else class="space-y-2">
            <li
              v-for="product in shopifyProducts"
              :key="product.id"
              @click="selectProduct(product)"
              class="flex items-center p-2 rounded-lg hover:bg-gray-100 cursor-pointer"
            >
              <img v-if="product.image_url" :src="product.image_url" alt="Product Image" class="w-16 h-16 object-cover rounded-md mr-4">
              <div class="flex-grow">
                <h3 class="font-semibold">{{ product.title }}</h3>
                <p class="text-sm text-gray-600 truncate">{{ product.description }}</p>
              </div>
            </li>
          </ul>
        </div>

        <div class="mt-4 text-right">
            <button @click="closeShopifyModal" class="px-4 py-2 bg-gray-300 rounded-lg hover:bg-gray-400">Close</button>
        </div>
      </div>
    </div>

  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import axios from 'axios';

const postContent = ref('');
const showShopifyModal = ref(false);
const shopifyIntegrations = ref([]);
const selectedIntegration = ref(null);
const shopifyProducts = ref([]);
const loadingProducts = ref(false);

// Fetch connected integrations when the component mounts
onMounted(async () => {
  try {
    const response = await axios.get('/api/shopify/integrations');
    shopifyIntegrations.value = response.data.data;
    if (shopifyIntegrations.value.length > 0) {
      // Automatically select the first integration
      selectedIntegration.value = shopifyIntegrations.value[0];
    }
  } catch (error) {
    console.error('Failed to fetch Shopify integrations:', error);
  }
});

function submitPost() {
  // Logic to submit the post will go here
  console.log('Submitting post:', postContent.value);
  alert('Post submitted! (See console for content)');
}

async function importFromShopify() {
  if (!selectedIntegration.value) {
    alert('No Shopify store connected.');
    return;
  }

  showShopifyModal.value = true;
  loadingProducts.value = true;
  shopifyProducts.value = [];

  try {
    const response = await axios.get(`/api/shopify/integrations/${selectedIntegration.value.id}/products`);
    shopifyProducts.value = response.data.data;
  } catch (error) {
    console.error('Failed to fetch Shopify products:', error);
    alert('Could not fetch products from Shopify.');
  } finally {
    loadingProducts.value = false;
  }
}

function selectProduct(product) {
  postContent.value = `${product.title}\n\n${product.description}\n\nGet it here: ${product.url}`;
  closeShopifyModal();
}

function closeShopifyModal() {
  showShopifyModal.value = false;
}
</script>
