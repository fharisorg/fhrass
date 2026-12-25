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
      <b-card-text>Please check back later.</b-card-text>
    </b-card>

    <b-row v-else>
      <b-col
        v-for="book in books"
        :key="book.id"
        md="6"
        xl="4"
        class="mb-2"
      >
        <b-card
          class="book-card h-100 mb-0"
          :img-src="book.cover_image"
          :img-alt="book.title"
          img-top
        >
          <h4
            class="mb-25"
            dir="auto"
          >
            {{ book.title }}
          </h4>
          <p
            class="text-muted"
            dir="auto"
          >
            {{ book.author }}
          </p>
          <b-card-text dir="auto">
            {{ book.description }}
          </b-card-text>
          <b-badge
            v-for="genre in book.genres"
            :key="genre"
            variant="light-primary"
            class="mr-50"
          >
            {{ genre }}
          </b-badge>
        </b-card>
      </b-col>
    </b-row>
  </div>
</template>

<script>
import {
  BBadge, BButton, BCard, BCardText, BCol, BRow, BSpinner,
} from 'bootstrap-vue'
import axios from '@axios'

export default {
  components: {
    BBadge,
    BButton,
    BCard,
    BCardText,
    BCol,
    BRow,
    BSpinner,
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

<style lang="scss" scoped>
// Follow each text's own direction, so Arabic aligns right
.book-card [dir='auto'] {
  text-align: start;
}
</style>
