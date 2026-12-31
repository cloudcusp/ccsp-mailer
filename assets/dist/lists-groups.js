import {
    ref,
    watch,
    toRef,
    onBeforeUnmount
} from 'vue';

import {
    useRouter,
    useRoute
} from 'vue-router';

import ListsManager from './lists.js';
import TagsManager from './tags.js';
import ListVerification from './listverification.js';

window.__CCSP_SPA_WRAPPER_MODE = true;

const ROUTE_BY_TAB = {
    lists: 'contacts.lists',
    tags: 'contacts.tags',
    segments: 'contacts.segments',
    verification: 'contacts.list-verification',
    companies: 'contacts.companies'
};

const TAB_BY_ROUTE = {
    'contacts.lists': 'lists',
    'contacts.tags': 'tags',
    'contacts.segments': 'segments',
    'contacts.list-verification': 'verification',
    'contacts.companies': 'companies'
};

const tabs = [
    { key: 'lists', label: 'Lists', icon: 'fa-list' },
    { key: 'tags', label: 'Tags', icon: 'fa-tag' },
    { key: 'segments', label: 'Dynamic Segments', icon: 'fa-filter' },
    { key: 'verification', label: 'List Verification', icon: 'fa-shield-alt' },
    { key: 'companies', label: 'Companies', icon: 'fa-building' }
];

const ListsGroups = {
    name: 'ListsGroups',

    components: {
        ListsManager,
        TagsManager,
        ListVerification
    },

    props: {
        initialTab: {
            type: String,
            default: 'lists'
        },
        segmentModule: {
            type: [Object, Function],
            default: null
        },
        companiesModule: {
            type: [Object, Function],
            default: null
        }
    },

    setup(props) {
        const router = useRouter();
        const route = useRoute();

        const activeTab = ref(
            TAB_BY_ROUTE[route.name] ||
            props.initialTab ||
            'lists'
        );

        const segmentModule = toRef(props, 'segmentModule');
        const companiesModule = toRef(props, 'companiesModule');

        watch(
            () => route.name,
            (routeName) => {
                if (TAB_BY_ROUTE[routeName]) {
                    activeTab.value = TAB_BY_ROUTE[routeName];
                }
            }
        );

        watch(
            () => props.initialTab,
            (tab) => {
                if (ROUTE_BY_TAB[tab]) {
                    activeTab.value = tab;
                }
            }
        );

        const changeTab = (tab) => {
            if (!ROUTE_BY_TAB[tab]) return;

            activeTab.value = tab;

            if (route.name !== ROUTE_BY_TAB[tab]) {
                router.push({
                    name: ROUTE_BY_TAB[tab]
                }).catch(() => {});
            }
        };

        onBeforeUnmount(() => {
            activeTab.value = '';
        });

        return {
            tabs,
            activeTab,
            segmentModule,
            companiesModule,
            changeTab
        };
    },

    template: `
        <div class="ccsp-lists-groups-wrapper">
            <div class="ccspmailer-tabs-wrapper">
                <div
                    class="ccspmailer-tabs-nav"
                    role="tablist"
                    aria-label="Lists and Groups"
                >
                    <button
                        v-for="tab in tabs"
                        :key="tab.key"
                        type="button"
                        role="tab"
                        :aria-selected="activeTab === tab.key"
                        :class="[
                            'ccspmailer-tab-button',
                            { 'is-active': activeTab === tab.key }
                        ]"
                        @click="changeTab(tab.key)"
                    >
                        <i :class="['fas', tab.icon]"></i>
                        {{ tab.label }}
                    </button>
                </div>

                <div
                    v-if="activeTab === 'lists'"
                    class="ccspmailer-tab-panel is-active"
                    role="tabpanel"
                >
                    <ListsManager />
                </div>

                <div
                    v-if="activeTab === 'tags'"
                    class="ccspmailer-tab-panel is-active"
                    role="tabpanel"
                >
                    <TagsManager />
                </div>

                <div
                    v-if="activeTab === 'segments'"
                    class="ccspmailer-tab-panel is-active"
                    role="tabpanel"
                >
                    <component
                        v-if="segmentModule"
                        :is="segmentModule"
                    />
                </div>

                <div
                    v-if="activeTab === 'verification'"
                    class="ccspmailer-tab-panel is-active"
                    role="tabpanel"
                >
                    <ListVerification />
                </div>

                <div
                    v-if="activeTab === 'companies'"
                    class="ccspmailer-tab-panel is-active"
                    role="tabpanel"
                >
                    <component
                        v-if="companiesModule"
                        :is="companiesModule"
                    />
                </div>
            </div>
        </div>
    `
};

export default ListsGroups;
export { ListsGroups };