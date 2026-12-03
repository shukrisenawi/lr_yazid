<script lang="ts">
import { computed, defineComponent, h, type PropType } from 'vue';
import {
    customizationCss,
    type TemplateCustomization,
} from '@/lib/templateCustomization';

export default defineComponent({
    props: {
        template: String,
        customization: Object as PropType<TemplateCustomization>,
    },
    setup(props) {
        const css = computed(() =>
            customizationCss(props.template, props.customization),
        );
        return () =>
            css.value
                ? h('style', { 'data-storefront-customization': '' }, css.value)
                : null;
    },
});
</script>
