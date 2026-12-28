<script setup lang="ts">
import { Heart } from "lucide-vue-next";
import type { Event } from "../types";
import { eventImage } from "../media";
defineProps<{ event: Event; saved?: boolean; featured?: boolean }>();
defineEmits<{ open: [event: Event]; save: [id: number] }>();
const day = (value: string) =>
    new Date(value).toLocaleDateString("pt-BR", { day: "2-digit" });
const month = (value: string) =>
    new Date(value)
        .toLocaleDateString("pt-BR", { month: "short" })
        .replace(".", "");
const when = (value: string) => {
    const date = new Date(value);
    const weekday = date.toLocaleDateString("pt-BR", { weekday: "long" });
    const hour = date.toLocaleTimeString("pt-BR", {
        hour: "2-digit",
        minute: "2-digit",
    });
    return `${weekday}, ${hour}`;
};
</script>
<template>
    <article class="event-card" :data-event="event.id" :class="{ featured }">
        <div class="card-cover">
            <button
                class="cover-link"
                tabindex="-1"
                aria-hidden="true"
                @click="$emit('open', event)"
            >
                <img
                    :src="eventImage(event)"
                    alt=""
                    :loading="featured ? 'eager' : 'lazy'"
                    width="900"
                    height="600"
                />
            </button>
            <button
                class="save-button"
                :class="{ saved }"
                :aria-label="`${saved ? 'Remover dos salvos' : 'Salvar'} ${event.title}`"
                :aria-pressed="!!saved"
                @click="$emit('save', event.id)"
            >
                <Heart :size="20" :fill="saved ? 'currentColor' : 'none'" />
            </button>
        </div>
        <button class="card-info" @click="$emit('open', event)">
            <span class="card-date"
                ><strong>{{ day(event.starts_at) }}</strong
                ><small>{{ month(event.starts_at) }}</small></span
            >
            <span class="card-copy">
                <span class="card-title" role="heading" aria-level="3">{{
                    event.title
                }}</span>
                <span>{{ event.city }}, {{ when(event.starts_at) }}</span>
                <span class="spots"
                    >{{ event.category }}, {{
                        Math.max(0, event.capacity - event.registrations_count)
                    }}
                    vagas</span
                >
            </span>
        </button>
    </article>
</template>
