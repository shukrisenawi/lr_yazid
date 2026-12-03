<script lang="ts">
import { computed, defineComponent, h, type PropType } from 'vue';
import GoogleFontEmbed from './GoogleFontEmbed.vue';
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
                ? [
                      h(GoogleFontEmbed, {
                          fonts: [
                              props.customization?.font,
                              props.customization?.heading_font,
                          ],
                      }),
                      css.value
                          ? h(
                                'style',
                                { 'data-storefront-customization': '' },
                                css.value,
                            )
                          : null,
                  ]
                : null;
    },
});
</script>
