<template>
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
    <slot />
  </b-card>
</template>

<script>
import { BBadge, BCard, BCardText } from 'bootstrap-vue'

export default {
  components: {
    BBadge,
    BCard,
    BCardText,
  },
  props: {
    book: {
      type: Object,
      required: true,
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
