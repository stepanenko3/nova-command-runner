<template>
    <button
        type="button"
        class="inline-flex relative items-center justify-center w-8 h-8 focus:outline-none focus:ring rounded-lg"
    >
        <span :class="{ invisible: processing || loading }">
            <slot />
            <NovaIcon v-if="type" type="solid" :name="iconName" />
        </span>

        <span
            v-if="processing || loading"
            class="absolute"
            style="top: 50%; left: 50%; transform: translate(-50%, -50%)"
            >
            <Loader class="text-gray-500" width="32" />
        </span>
    </button>
</template>

<script>
    import NovaIcon from "./NovaIcon.js";

    // Heroicons v2 names; NovaIcon maps them back for Nova 4.
    const legacyNames = { refresh: "arrow-path", search: "magnifying-glass" };

    export default {
        components: { NovaIcon },
        computed: {
            iconName() {
                return legacyNames[this.type] || this.type;
            },
        },
        props: {
            type: {
                type: String,
                required: false,
            },

            loading: {
                type: Boolean,
                default: false,
            },

            processing: {
                type: Boolean,
                default: false,
            },
        },
    }
</script>
