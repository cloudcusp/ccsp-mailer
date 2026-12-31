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

import AllCampaignsManager from './campall.js';
import CampaignsManager from './campnorm.js';

const ROUTE_BY_TAB = {
    all: 'campaigns',
    normal: 'campaigns.normal',
    recurring: 'campaigns.recurring',
    sequence: 'campaigns.sequence'
};

const TAB_BY_ROUTE = {
    campaigns: 'all',
    'campaigns.create': 'all',
    'campaigns.normal': 'normal',
    'campaigns.recurring': 'recurring',
    'campaigns.sequence': 'sequence'
};

const tabs = [
    { key: 'all', label: 'All Campaigns', icon: 'fa-list' },
    { key: 'normal', label: 'Normal Campaigns', icon: 'fa-mail-bulk' },
    { key: 'recurring', label: 'Recurring Campaigns', icon: 'fa-sync-alt' },
    { key: 'sequence', label: 'Sequence Campaigns', icon: 'fa-stream' }
];

const Campaigns = {
    name: 'Campaigns',

    components: {
        AllCampaignsManager,
        CampaignsManager
    },

    props: {
        initialTab: {
            type: String,
            default: 'all'
        },
        recurringModule: {
            type: [Object, Function],
            default: null
        },
        sequenceModule: {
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
            'all'
        );

        const recurringModule = toRef(props, 'recurringModule');
        const sequenceModule = toRef(props, 'sequenceModule');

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
            recurringModule,
            sequenceModule,
            changeTab
        };
    },

    template: `
        <div class="ccsp-campaigns-wrapper">
            <div class="ccspmailer-tabs-wrapper">
                <div
                    class="ccspmailer-tabs-nav"
                    role="tablist"
                    aria-label="Campaign types"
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
                    v-if="activeTab === 'all'"
                    class="ccspmailer-tab-panel is-active"
                    role="tabpanel"
                >
                    <AllCampaignsManager />
                </div>

                <div
                    v-if="activeTab === 'normal'"
                    class="ccspmailer-tab-panel is-active"
                    role="tabpanel"
                >
                    <CampaignsManager />
                </div>

                <div
                    v-if="activeTab === 'recurring'"
                    class="ccspmailer-tab-panel is-active"
                    role="tabpanel"
                >
                    <component
                        v-if="recurringModule"
                        :is="recurringModule"
                    />
                </div>

                <div
                    v-if="activeTab === 'sequence'"
                    class="ccspmailer-tab-panel is-active"
                    role="tabpanel"
                >
                    <component
                        v-if="sequenceModule"
                        :is="sequenceModule"
                    />
                </div>
            </div>
        </div>
    `
};

export default Campaigns;
export { Campaigns };