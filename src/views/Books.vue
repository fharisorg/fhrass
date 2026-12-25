<template>
  <div>
    <b-form-input
      v-model="search"
      class="mb-2"
      type="search"
      placeholder="Search by title or author"
      aria-label="Search books"
      maxlength="100"
      debounce="300"
      dir="auto"
    />

    <div
      v-if="loading"
      class="text-center my-5"
    >
      <b-spinner
        variant="primary"
        label="Loading books"
      />
    </div>

    <b-card
      v-else-if="failed"
      class="text-center"
    >
      <b-card-text>The books could not be loaded.</b-card-text>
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
      title="No books found"
    />

    <b-row v-else>
      <b-col
        v-for="book in books"
        :key="book.id"
        md="6"
        xl="4"
        class="mb-2"
      >
        <book-card :book="book">
          <div class="mt-1">
            <b-form-rating
              :value="book.my_rating"
              :disabled="saving.includes(book.id)"
              :aria-label="`Your rating for ${book.title}`"
              variant="warning"
              inline
              no-border
              show-clear
              class="pl-0"
              @change="rate(book, $event)"
            />
            <small class="d-block text-muted">
              <template v-if="book.ratings_count">
                Average {{ book.average_rating }} from {{ book.ratings_count }} {{ book.ratings_count === 1 ? 'rating' : 'ratings' }}
              </template>
              <template v-else>No ratings yet</template>
            </small>
          </div>
        </book-card>
      </b-col>
    </b-row>

    <b-pagination
      v-if="total > perPage"
      v-model="page"
      :total-rows="total"
      :per-page="perPage"
      align="center"
    />
  </div>
</template>

<script>
import {
  BButton, BCard, BCardText, BCol, BFormInput, BFormRating, BPagination, BRow, BSpinner,
} from 'bootstrap-vue'
import axios from '@axios'
import ToastificationContent from '@core/components/toastification/ToastificationContent.vue'
import BookCard from '@/components/BookCard.vue'

export default {
  components: {
    BButton,
    BCard,
    BCardText,
    BCol,
    BFormInput,
    BFormRating,
    BPagination,
    BRow,
    BSpinner,
    BookCard,
  },
  data() {
    return {
      books: [],
      search: '',
      page: 1,
      perPage: 12,
      total: 0,
      loading: true,
      failed: false,
      saving: [],
      latestRequest: 0,
    }
  },
  watch: {
    page: 'load',
    search() {
      // Changing the page already reloads the list
      if (this.page === 1) this.load()
      else this.page = 1
    },
  },
  created() {
    this.load()
  },
  methods: {
    async load() {
      this.latestRequest += 1
      const request = this.latestRequest
      this.loading = true
      this.failed = false
      try {
        const { data } = await axios.get('/books', { params: { search: this.search, page: this.page } })
        // Ignore answers to an older search or page
        if (request !== this.latestRequest) return
        this.books = data.data
        this.total = data.total
        this.perPage = data.per_page
      } catch (e) {
        if (request === this.latestRequest) this.failed = true
      } finally {
        if (request === this.latestRequest) this.loading = false
      }
    },
    async rate(book, rating) {
      const previous = book.my_rating
      this.saving.push(book.id)
      this.update(book, { my_rating: rating })
      try {
        const url = `/books/${book.id}/rating`
        const { data } = rating ? await axios.put(url, { rating }) : await axios.delete(url)
        this.update(book, data)
      } catch (e) {
        this.update(book, { my_rating: previous })
        this.$toast({
          component: ToastificationContent,
          props: {
            title: 'Your rating was not saved',
            text: 'Please try again.',
            icon: 'AlertTriangleIcon',
            variant: 'danger',
          },
        })
      } finally {
        this.saving = this.saving.filter(id => id !== book.id)
      }
    },
    update(book, changes) {
      Object.assign(book, changes)
    },
  },
}
</script>
