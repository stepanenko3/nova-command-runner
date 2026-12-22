import { h, resolveComponent } from "vue";

// Nova 5's Icon (laravel-nova-ui) takes a Heroicons v2 `name` and a `type` (outline/solid/mini/micro);
// Nova 4's global Icon takes a Heroicons v1 name as `type` and a `solid` flag. Render whichever exists.
const nova4Names = { "arrow-path": "refresh", "magnifying-glass": "search" };

export default {
    name: "NovaIcon",
    props: {
        name: { type: String, required: true },
        type: { type: String, default: "outline" },
    },
    setup(props) {
        return () => {
            const Icon = window.LaravelNovaUi?.Icon;

            if (Icon) {
                return h(Icon, { name: props.name, type: props.type });
            }

            return h(resolveComponent("Icon"), {
                type: nova4Names[props.name] || props.name,
                solid: props.type === "solid",
            });
        };
    },
};
