import { createApp, ref, reactive, computed, onMounted, watch, nextTick } from 'vue';
import ElementPlus, { ElNotification, ElMessageBox, ElLoading } from 'element-plus';
import * as echarts from 'echarts'; // If the file uses charts


        /**
         * Form Template Card Component
         */
        const FormTemplateCard = ({
            
            template: `
                <div class="subsform-template-card">
                    <div class="subsform-template-preview">
                        <div class="subsform-preview-content">
                            <div class="subsform-preview-icon">
                                <i :class="getFormIcon(form.type)"></i>
                            </div>
                            <h4>{{ form.name }}</h4>
                            <p>{{ form.description }}</p>
                        </div>
                        <div class="subsform-preview-overlay">
                        <!-- PREVIEW BUTTON -->
                           <!--   <el-button type="primary" size="small" @click="previewForm">
                                <i class="fas fa-eye"></i> Preview
                            </el-button> -->
                        </div>
                    </div>
                    <div class="subsform-template-footer">
                        <div class="subsform-template-info">
                            <div class="subsform-template-title">{{ form.name }}</div>
                            <el-tag size="small" effect="plain">{{ form.type }}</el-tag>
                        </div>
                        <div class="subsform-template-features">
                            <el-tag v-for="(feature, index) in form.features" :key="index" size="mini" effect="light">
                                {{ feature }}
                            </el-tag>
                        </div>
                    </div>
                    <div class="subsform-template-code">
                        <div class="subsform-code-header">
                            <span class="subsform-code-label">Shortcode:</span>
                            <el-button text size="small" @click="copyShortcode" class="subsform-copy-btn">
                                <i class="fas fa-copy"></i> Copy
                            </el-button>
                        </div>
                        <div class="subsform-code-block">
                            <code>{{ form.shortcode }}</code>
                        </div>
                    </div>
                </div>
            `,

            props: {
                form: Object
            },

            setup(props) {
                const getFormIcon = (type) => {
                    const icons = {
                        'form1': 'fas fa-columns',
                        'form2': 'fas fa-columns',
                        'form3': 'fas fa-columns',
                        'form4': 'fas fa-columns',
                        'form5': 'fas fa-window-maximize',
                        'form6': 'fas fa-window-maximize',
                        'default': 'fas fa-form'
                    };
                    return icons[type] || icons['default'];
                };

                const previewForm = () => {
                    const previewUrl = `${window.location.origin}/?p=${props.form.previewPageId || 1}&preview=true`;
                    window.open(previewUrl, 'preview', 'width=800,height=900');
                };

                const copyShortcode = () => {
                    navigator.clipboard.writeText(props.form.shortcode).then(() => {
                        ElNotification({
                            title: 'Success',
                            message: 'Shortcode copied to clipboard!',
                            type: 'success',
                            duration: 2000,
                            position: 'bottom-right'
                        });
                    }).catch(() => {
                        ElMessage.error('Failed to copy shortcode');
                    });
                };

                return {
                    getFormIcon,
                    previewForm,
                    copyShortcode
                };
            }
        });

        /**
         * Main Subscription Forms Manager App
         */
const TemplateSubscribeFormsApp = {
    name: 'TemplateSubscribeFormsApp',
            template: `
                <div class="subsform-manager-wrapper">

                    <!-- PROFESSIONAL HEADER -->
                    <div class="subsform-stats-header">
                        <div class="subsform-stats-header-left">
                            <h1 class="subsform-page-title">
                                <i class="fas fa-user-plus"></i>
                                Subscription Forms
                            </h1>
                            <p class="subsform-page-subtitle">Choose and customize subscription forms for your campaigns</p>
                        </div>
                    </div>

                    <!-- HOW TO USE SECTION -->
                    <el-card class="subsform-how-to-card">
                        <template #header>
                            <div class="subsform-how-to-header">
                                <i class="fas fa-question-circle"></i>
                                <span>How to Use Subscription Forms</span>
                            </div>
                        </template>

                        <!--show information that form can also be used via widgets -->
                      <!--  <el-alert
                            title="Pro Tip: Subscription forms can also be loaded via WordPress widgets! Look for CloudCusp Mailer Subscription widget in Appearance > Widgets to add forms to sidebars and footers."
                            type="info"
                            show-icon
                            class="subsform-widget-tip"
                            style="margin-bottom: 20px; max-width: fit-content;"
                            :closable="false"
                        ></el-alert> -->
                        
                        <el-row :gutter="20" class="subsform-how-to-steps">
                            <el-col :xs="24" :sm="24" :md="12">
                                <div class="subsform-how-to-step">
                                    <div class="subsform-step-number">1</div>
                                    <div class="subsform-step-content">
                                        <h4>Choose a Form</h4>
                                        <p>Select one of the pre-built subscription form templates below based on your needs.</p>
                                    </div>
                                </div>
                            </el-col>
                            <el-col :xs="24" :sm="24" :md="12">
                                <div class="subsform-how-to-step">
                                    <div class="subsform-step-number">2</div>
                                    <div class="subsform-step-content">
                                        <h4>Copy the Shortcode</h4>
                                        <p>Click the "Copy" button to copy the shortcode to your clipboard.</p>
                                    </div>
                                </div>
                            </el-col>
                            <el-col :xs="24" :sm="24" :md="12">
                                <div class="subsform-how-to-step">
                                    <div class="subsform-step-number">3</div>
                                    <div class="subsform-step-content">
                                        <h4>Paste in Your Page</h4>
                                        <p>Add the shortcode to any WordPress page or post using the block editor or text editor.</p>
                                    </div>
                                </div>
                            </el-col>
                            <el-col :xs="24" :sm="24" :md="12">
                                <div class="subsform-how-to-step">
                                    <div class="subsform-step-number">4</div>
                                    <div class="subsform-step-content">
                                        <h4>Customize with Attributes</h4>
                                        <p>Add attributes like title, button_text, lists, and more to customize the form.</p>
                                    </div>
                                </div>
                            </el-col>
                        </el-row>

                        <el-divider></el-divider>

                        <div class="subsform-shortcode-example">
                            <h4>Example with Attributes:</h4>
                            <div class="subsform-code-block-example">
                                <code>[ccspmailer_form form="form1" lists="1,2" title="Join Our Newsletter" button_text="Subscribe Now" show_name_fields="true" description="Get exclusive updates delivered to your inbox"]</code>
                            </div>
                            <div class="subsform-attributes-table">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Attribute</th>
                                            <th>Description</th>
                                            <th>Example</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td><code>form</code></td>
                                            <td>Form template to use (form1, form2, form3, form4, form5, form6)</td>
                                            <td>form="form1"</td>
                                        </tr>
                                        <tr>
                                            <td><code>lists</code></td>
                                            <td>Comma-separated list IDs for subscription</td>
                                            <td>lists="1,2,3"</td>
                                        </tr>
                                        <tr>
                                            <td><code>title</code></td>
                                            <td>Form title/heading</td>
                                            <td>title="Newsletter"</td>
                                        </tr>
                                        <tr>
                                            <td><code>button_text</code></td>
                                            <td>Submit button text</td>
                                            <td>button_text="Join Now"</td>
                                        </tr>
                                        <tr>
                                            <td><code>show_name_fields</code></td>
                                            <td>Show first/last name fields (true/false)</td>
                                            <td>show_name_fields="true"</td>
                                        </tr>
                                        <tr>
                                            <td><code>description</code></td>
                                            <td>Form description text</td>
                                            <td>description="Join us today"</td>
                                        </tr>
                                        <tr>
                                            <td><code>redirect_url</code></td>
                                            <td>Redirect URL after submission</td>
                                            <td>redirect_url="https://example.com/thank-you"</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </el-card>

                    <!-- FORMS GRID SECTION -->
                    <div class="subsform-templates-section">
                        <h2 class="subsform-templates-title">
                            <i class="fas fa-layer-group"></i>
                            Available Form Templates
                        </h2>
                        
                        <div v-if="loading" class="subsform-loading-container">
                            <div class="subsform-spinner">
                                <i class="fas fa-spinner"></i>
                            </div>
                            <p>Loading form templates...</p>
                        </div>

                        <div v-if="!loading && formTemplates.length === 0" class="subsform-empty-state">
                            <i class="fas fa-inbox"></i>
                            <h3>No Form Templates Found</h3>
                            <p>No subscription form templates are currently available.</p>
                        </div>

                        <div v-if="!loading && formTemplates.length > 0" class="subsform-templates-grid">
                            <FormTemplateCard
                                v-for="form in formTemplates"
                                :key="form.id"
                                :form="form"
                            ></FormTemplateCard>
                        </div>
                    </div>

                </div>
            `,

            components: {
                FormTemplateCard
            },

            setup() {
                const loading = ref(false);
                const formTemplates = ref([]);

                const loadFormTemplates = () => {
                    loading.value = true;
                    try {
                        // Define all available form templates
                        const templates = [
                            {
                                id: 1,
                                name: 'Premium Form',
                                type: 'form1',
                                features: ['Theme-Aware' , 'Mobile-Optimized', 'Customizable Fields', 'GDPR-Compliant'],
                                description: 'Beautiful premium subscription form with animated background graphics, brand section, features list, and feature cards.',
                                shortcode: '[ccspmailer_form form="form1" lists="1" title="Join Our Community" button_text="Subscribe Now"]',
                                previewPageId: 1
                            },
                            {
                                id: 2,
                                name: 'Minimal Form',
                                type: 'form2',
                                features: ['Theme-Aware', 'Light-Mode Only', 'Fast Loading'],
                                description: 'Clean and minimal subscription form with essential fields only. Perfect for any domain and use case.',
                                shortcode: '[ccspmailer_form form="form2" lists="1" title="Subscribe" button_text="Join"]',
                                previewPageId: 1
                            },
                            {
                                id: 3,
                                name: 'Standard Form',
                                type: 'form3',
                                features: ['Balanced Design', 'Typical Features', 'Light-Mode only'],
                                description: 'Standard subscription form layout with balanced design and typical features.',
                                shortcode: '[ccspmailer_form form="form3" lists="1" title="Newsletter Signup" button_text="Subscribe"]',
                                previewPageId: 1
                            },
                            {
                                id: 4,
                                name: 'Advanced Form',
                                type: 'form4',
                                features: ['Theme-Aware','Light-Mode','Dark-Mode'],
                                description: 'Advanced form template with additional features and customization options.',
                                shortcode: '[ccspmailer_form form="form4" lists="1" title="Get Started" button_text="Subscribe"]',
                                previewPageId: 1
                            },
                            {
                                id: 5,
                                name: 'Horizontal',
                                type: 'form5',
                                features: ['Theme-Aware', 'Horizontal', 'Light-Mode Only', 'Fast Loading'],
                                description: 'Horizontal mode subscription form with a modern layout and responsive design.',
                                shortcode: '[ccspmailer_form form="form5" lists="1" title="Join Our Community" button_text="Subscribe Now"]',
                                previewPageId: 1
                            },
                            {
                                id: 6,
                                name: 'Horizontal 2',
                                type: 'form6',
                                features: ['Theme-Aware','Horizontal', 'Dark Mode', 'Fast Loading'],
                                description: 'Modern subscription form with a clean design and intuitive user experience.',
                                shortcode: '[ccspmailer_form form="form6" lists="1" title="Subscribe" button_text="Join"]',
                                previewPageId: 1
                            }
                        ];

                        formTemplates.value = templates;
                    } catch (error) {
                        console.error('Error loading templates:', error);
                        ElNotification({
                            title: 'Error',
                            message: 'Failed to load form templates',
                            type: 'error',
                            duration: 3000,
                            position: 'bottom-right'
                        });
                    } finally {
                        loading.value = false;
                    }
                };

                onMounted(() => {
                    loadFormTemplates();
                });

                return {
                    loading,
                    formTemplates
                };
            }
        };


// old working legacy way 
        // app.use(ElementPlus, {
        //     zIndex: 99999
        // });

        // const container = document.getElementById('ccspmailer-subscribeforms-vue-container');
        // if (container) {
        //     console.log('✅ Subscription Forms container found, mounting Vue app...');
        //     app.mount(container);
        //     console.log('✅ Vue app mounted successfully!');
        // } else {
        //     console.error('❌ CRITICAL: Subscription Forms Vue container not found!');
        // }
//    old working legacy way 



// New spa  way 
export default TemplateSubscribeFormsApp;

// Legacy mode mounting
const legacyMount = document.getElementById(
    'ccspmailer-subscribeforms-vue-container'
);

if (legacyMount) {
    const app = createApp(TemplateSubscribeFormsApp);

    app.use(ElementPlus, { zIndex: 99999 });
    app.mount(legacyMount);
}


// new spa way 


