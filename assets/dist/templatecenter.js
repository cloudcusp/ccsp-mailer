import { h } from 'vue';
import { RouterView, useRoute, useRouter } from 'vue-router';

const TemplatesCenter = {
    name: 'TemplatesCenter',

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
                name: 'templates',
                label: 'Email Templates',
                icon: 'fa-envelope',
            },
            // {
            //     name: 'templates.subscription-forms',
            //     label: 'Subscription Forms',
            //     icon: 'fa-user-plus',
            // },
        ];

        return h('div', { class: 'ccsp-template-center' }, [
            h(
                'div',
                {
                    class: 'ccsp-template-tabs',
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
                                'ccsp-template-tab',
                                {
                                    'is-active':
                                        activeName === tab.name,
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

export default TemplatesCenter;