import { h } from 'vue';
import { RouterView, useRoute, useRouter } from 'vue-router';

const FormsCenter = {
    name: 'FormsCenter',

    setup() {
        const route = useRoute();
        const router = useRouter();

        return {
            route,
            router,
        };
    },

    methods: {
        goTab(name) {
            const promise = this.router.push({ name });

            if (promise && typeof promise.catch === 'function') {
                promise.catch(() => {});
            }
        },
    },

    render() {
        const activeName = this.route.name;

        const tabs = [
            {
                name: 'forms.builtin',
                label: 'Built-in Forms',
                icon: 'fa-user-plus',
            },
            {
                name: 'forms.external',
                label: 'External Forms',
                icon: 'fa-external-link-alt',
            },
        ];

        return h('div', { class: 'ccsp-forms-center' }, [
            h(
                'div',
                {
                    class: 'ccsp-forms-tabs',
                    role: 'tablist',
                },
                tabs.map((tab) =>
                    h(
                        'button',
                        {
                            key: tab.name,
                            type: 'button',
                            role: 'tab',
                            'aria-selected':
                                activeName === tab.name ? 'true' : 'false',
                            class: [
                                'ccsp-forms-tab',
                                {
                                    'is-active': activeName === tab.name,
                                },
                            ],
                            onClick: () => this.goTab(tab.name),
                        },
                        [
                            h('i', {
                                class: ['fas', tab.icon],
                            }),
                            h('span', null, tab.label),
                        ]
                    )
                )
            ),

            h(RouterView),
        ]);
    },
};

export default FormsCenter;