<template>
  <div>
    <div
      v-if="loading"
      class="text-center my-5"
    >
      <b-spinner
        variant="primary"
        label="Loading recommendations"
      />
    </div>

    <b-card
      v-else-if="failed"
      class="text-center"
    >
      <b-card-text>Your recommendations could not be loaded.</b-card-text>
      <b-button
        variant="primary"
        @click="load"
      >
        Try again
      </b-button>
    </b-card>

    <b-card
      v-else-if="!books.length"
      class="text-center"
      title="No recommendations right now"
    >
      <b-card-text>Rate a few books to get suggestions, or check back later.</b-card-text>
      <b-button
        variant="primary"
        :to="{ name: 'books' }"
      >
        Browse books
      </b-button>
    </b-card>

    <b-row v-else>
      <b-col
        v-for="book in books"
        :key="book.id"
        md="6"
        xl="4"
        class="mb-2"
      >
        <book-card :book="book" />
      </b-col>
    </b-row>
  </div>
</template>

<script>
import {
  BButton, BCard, BCardText, BCol, BRow, BSpinner,
} from 'bootstrap-vue'
import axios from '@axios'
import BookCard from '@/components/BookCard.vue'

export default {
  components: {
    BButton,
    BCard,
    BCardText,
    BCol,
    BRow,
    BSpinner,
    BookCard,
  },
  data() {
    return {
      books: [],
      loading: true,
      failed: false,
    }
  },
  created() {
    this.load()
  },
  methods: {
    async load() {
      this.loading = true
      this.failed = false
      try {
        const { data } = await axios.get('/recommendations')
        this.books = data.data
      } catch (e) {
        this.failed = true
      } finally {
        this.loading = false
      }
    },
  },
}
</script>
