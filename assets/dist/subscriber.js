import { createApp, ref, reactive, computed, onMounted, watch, nextTick } from 'vue';
import ElementPlus, { ElNotification, ElMessageBox, ElLoading } from 'element-plus';
import * as echarts from 'echarts'; // If the file uses charts

import EmailEditorPane from './components/emaileditorpane.js';
// import './components/emaileditorpane.css';

import Papa from 'papaparse'; // For CSV parsing in import functionality
// import Papa from 'https://cdn.jsdelivr.net/npm/papaparse@5.5.3/+esm';
  
        /**
         * Column Visibility Toggle Component
         */
        const ColumnVisibilityToggle = {
            template: `
                <div class="ccsp-column-visibility-menu">
                    <el-popover
                        placement="bottom-start"
                        :width="250"
                        trigger="click"
                    >
                        <template #reference>
                            <el-button type="text" size="small" title="Toggle column visibility">
                                <i class="fas fa-columns"></i> Columns
                            </el-button>
                        </template>

                        <div style="display: flex; flex-direction: column;">
                            <div style="font-weight: 600; font-size: 12px; margin-bottom: 8px;">
                                Show/Hide Columns
                            </div>

                            <el-checkbox
                                v-model="columns.email"
                                @change="updateColumns"
                            >
                                Email
                            </el-checkbox>

                            <el-checkbox
                                v-model="columns.name"
                                @change="updateColumns"
                            >
                                Name
                            </el-checkbox>

                            <el-checkbox
                                v-model="columns.phone"
                                @change="updateColumns"
                            >
                                Phone
                            </el-checkbox>

                            <el-checkbox
                                v-model="columns.status"
                                @change="updateColumns"
                            >
                                Status
                            </el-checkbox>

                            <el-checkbox
                                v-model="columns.contact_type"
                                @change="updateColumns"
                            >
                                Contact Type
                            </el-checkbox>

                            <el-checkbox
                                v-model="columns.company"
                                @change="updateColumns"
                            >
                                Company
                            </el-checkbox>

                            <el-checkbox
                                v-model="columns.location"
                                @change="updateColumns"
                            >
                                Location
                            </el-checkbox>

                            <el-checkbox
                                v-model="columns.referrer"
                                @change="updateColumns"
                            >
                                Referrer
                            </el-checkbox>

                            <el-checkbox
                                v-model="columns.lifetime_value"
                                @change="updateColumns"
                            >
                                Lifetime Value
                            </el-checkbox>

                            <el-checkbox
                                v-model="columns.subscribed_at"
                                @change="updateColumns"
                            >
                                Subscribed Date
                            </el-checkbox>

                            <el-checkbox
                                v-model="columns.last_activity"
                                @change="updateColumns"
                            >
                                Last Activity
                            </el-checkbox>

                            <el-checkbox
                                v-model="columns.lists"
                                @change="updateColumns"
                            >
                                Lists
                            </el-checkbox>

                            <el-checkbox
                                v-model="columns.tags"
                                @change="updateColumns"
                            >
                                Tags
                            </el-checkbox>

                            <el-checkbox
                                v-model="columns.ip_address"
                                @change="updateColumns"
                            >
                                IP Address
                            </el-checkbox>

                            <el-divider style="margin: 8px 0;"></el-divider>

                            <el-button type="primary" size="small" @click="resetColumns" style="width: 100%;">
                                Reset to Default
                            </el-button>
                        </div>
                    </el-popover>
                </div>
            `,

            props: {
                visibleColumns: Object
            },

            emits: ['update:visibleColumns'],

            setup(props, { emit }) {
                const columns = reactive({ ...props.visibleColumns });

                const updateColumns = () => {
                    emit('update:visibleColumns', { ...columns });
                    localStorage.setItem('ccsp_subscriber_columns', JSON.stringify(columns));
                };

                const resetColumns = () => {
                    const defaults = {
                        email: true,
                        name: true,
                        phone: false,
                        status: true,
                        contact_type: true,
                        referrer: true,
                        lifetime_value: false,
                        subscribed_at: true,
                        last_activity: false,
                        lists: true,
                        tags: true,
                        ip_address: false
                    };
                    Object.assign(columns, defaults);
                    updateColumns();
                };

                watch(() => props.visibleColumns, (newVal) => {
                    Object.assign(columns, newVal);
                }, { deep: true });

                return {
                    columns,
                    updateColumns,
                    resetColumns
                };
            }
        };

        /**
         * Import Subscribers Modal
         */
        const ImportSubscribersModal = {
            template: `
                <el-dialog
                    :model-value="visible"
                    width="80%"
                    top="4vh"
                    custom-class="csbup_upload_dialog"
                    class="csbup_upload_dialog"
                    :close-on-click-modal="false"
                    :destroy-on-close="true"
                    @close="handleClose"
                    @update:model-value="(val) => !val && handleClose()"
                >
                    <!-- Custom Header with Steps -->
                    <template #header>
                        <div class="csbup_dialog_header">
                            <div class="csbup_header_title">
                                <div class="csbup_header_icon"><i class="fas fa-users"></i></div>
                                <div>
                                    <h3>Import Subscribers</h3>
                                    <p>Upload a CSV file to add contacts to your lists</p>
                                </div>
                            </div>
                            <el-steps :active="currentStep + 1" finish-status="success" align-center simple class="csbup_steps">
                                <el-step title="Upload File" ><i class="fas fa-cloud-upload-alt"></i></el-step>
                                <el-step title="Map Columns" ><i class="fas fa-columns"></i></el-step>
                                <el-step title="Review" ><i class="fas fa-check-double"></i></el-step>
                                <el-step title="Result" ><i class="fas fa-poll"></i></el-step>
                            </el-steps>
                        </div>
                    </template>

                    <div class="csbup_wizard_body">

                        <!-- ========== STEP 1: UPLOAD FILE ========== -->
                        <div v-if="currentStep === 0" class="csbup_step_content">
                            <div class="csbup_split_layout">
                                <!-- Left: Instructions -->
                                <div class="csbup_left_panel">
                                    <div class="csbup_panel_header">
                                        <div class="csbup_panel_icon csbup_icon_blue"><i class="fas fa-info-circle"></i></div>
                                        <div><h3>File Requirements</h3><p>Ensure your file meets criteria.</p></div>
                                    </div>
                                    <div class="csbup_requirements_list">
                                        <div class="csbup_req_item"><i class="fas fa-file-csv"></i><span>Must be a .csv format</span></div>
                                        <div class="csbup_req_item"><i class="fas fa-weight-hanging"></i><span>Maximum file size: 10MB</span></div>
                                        <div class="csbup_req_item"><i class="fas fa-heading"></i><span>First row must be headers</span></div>
                                        <div class="csbup_req_item"><i class="fas fa-at"></i><span>Must contain an Email column</span></div>
                                    </div>
                                    <div class="csbup_tips_box">
                                        <div class="csbup_tips_header"><i class="fas fa-lightbulb"></i><span>Format Example</span></div>
                                        <pre class="csbup_code_block">Email, First Name, Last Name
        john@example.com, John, Doe
        jane@example.com, Jane, Smith</pre>
                                    </div>
                                </div>

                                <!-- Middle: Validation -->
                                <div class="csbup_middle_panel">
                                    <div class="csbup_panel_header">
                                        <div class="csbup_panel_icon csbup_icon_green"><i class="fas fa-clipboard-check"></i></div>
                                        <div><h3>Validation</h3><p>Automated checks.</p></div>
                                    </div>
                                    <div class="csbup_validation_list">
                                        <div v-for="item in validationItems" :key="item.key" class="csbup_validation_item" :class="'csbup_status_' + item.status">
                                            <div class="csbup_val_icon" :class="'csbup_val_icon_' + item.status"><i :class="item.icon"></i></div>
                                            <div class="csbup_val_label">
                                                <span class="csbup_val_name">{{ item.label }}</span>
                                                <span class="csbup_val_desc">{{ item.description }}</span>
                                            </div>
                                            <span v-if="item.status === 'valid'" class="csbup_badge csbup_badge_valid"><i class="fas fa-check-circle"></i> Valid</span>
                                            <span v-if="item.status === 'invalid'" class="csbup_badge csbup_badge_invalid"><i class="fas fa-times-circle"></i> Invalid</span>
                                            <span v-if="item.status === 'checking'" class="csbup_badge csbup_badge_checking"><i class="fas fa-spinner fa-spin"></i> Checking</span>
                                            <span v-if="item.status === 'pending'" class="csbup_badge csbup_badge_pending"><i class="fas fa-clock"></i> Pending</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Right: Upload Zone -->
                                <div class="csbup_right_panel">
                                    <div class="csbup_panel_header">
                                        <div class="csbup_panel_icon csbup_icon_purple"><i class="fas fa-cloud-upload-alt"></i></div>
                                        <div><h3>Upload Area</h3><p>Select your file.</p></div>
                                    </div>
                                    
                                    <div class="csbup_upload_zone_wrapper">
                                        <!-- Empty State -->
                                        <div v-if="!selectedFile && !isParsing" class="csbup_upload_dropzone" @click="triggerFileInput" @dragover.prevent @drop.prevent="handleFileDrop" :class="{'csbup_is_dragging': isDragging}">
                                            <div class="csbup_dropzone_content">
                                                <i class="fas fa-cloud-upload-alt csbup_dropzone_icon"></i>
                                                <h4>Drag & Drop CSV here</h4>
                                                <p>or click to browse</p>
                                            </div>
                                        </div>

                                        <!-- Parsing / Stats State -->
                                        <div v-if="selectedFile" class="csbup_file_stats_card">
                                            <div class="csbup_file_info_row">
                                                <i class="fas fa-file-csv csbup_csv_icon"></i>
                                                <div class="csbup_file_meta">
                                                    <span class="csbup_file_name">{{ selectedFile.name }}</span>
                                                    <span class="csbup_file_size">{{ formatFileSize(selectedFile.size) }}</span>
                                                </div>
                                                <el-button type="danger" size="small" circle @click="removeFile" :disabled="isParsing"><i class="fas fa-trash-alt"></i></el-button>
                                            </div>

                                            <div v-if="isParsing" class="csbup_parsing_state">
                                                <el-progress :percentage="parseProgress" :stroke-width="6" :show-text="true" status="success"></el-progress>
                                                <p>Analyzing file structure...</p>
                                            </div>

                                            <div v-if="!isParsing && fileDetails.rows > 0" class="csbup_stats_grid">
                                                <div class="csbup_stat_item"><i class="fas fa-list-ol"></i><div><strong>{{ fileDetails.rows.toLocaleString() }}</strong><small>Total Rows</small></div></div>
                                                <div class="csbup_stat_item"><i class="fas fa-columns"></i><div><strong>{{ fileDetails.columns }}</strong><small>Columns</small></div></div>
                                                <div class="csbup_stat_item csbup_valid_stat"><i class="fas fa-check-circle"></i><div><strong>{{ fileDetails.validRows.toLocaleString() }}</strong><small>Valid Rows</small></div></div>
                                                <div class="csbup_stat_item csbup_dup_stat"><i class="fas fa-clone"></i><div><strong>{{ fileDetails.duplicates }}</strong><small>Duplicates</small></div></div>
                                            </div>
                                        </div>
                                        <input ref="fileInput" type="file" accept=".csv" style="display:none" @change="handleFileSelect" />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- ========== STEP 2: MAP COLUMNS ========== -->
                        <div v-if="currentStep === 1" class="csbup_step_content">
                            <div class="csbup_two_col_layout">
                                <!-- Left: Mapping Table -->
                                <div class="csbup_mapping_section">
                                    <h3><i class="fas fa-tasks"></i> Column Mapping</h3>
                                    <p>Match your CSV columns to the corresponding subscriber fields. <strong style="color:#ef4444">* Email, First Name, and Last Name are required.</strong></p>
                                    <div class="csbup_mapping_table_wrap">
                                        <table class="csbup_mapping_table">
                                            <thead>
                                                <tr>
                                                    <th>CSV Column Header</th>
                                                    <th>Sample Data</th>
                                                    <th style="width: 200px;">Map To Field</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr v-for="(header, index) in fileDetails.headers" :key="index">
                                                    <td><strong>{{ header }}</strong></td>
                                                    <td class="csbup_sample_data">{{ fileDetails.sampleRow[index] || '—' }}</td>
                                                    <td>
                                                        <el-select v-model="mapping[header]" placeholder="Select field" size="small" filterable clearable>
                                                            <el-option v-for="field in targetFields" :key="field.key" :label="field.label" :value="field.key" :disabled="isFieldMapped(field.key, header)" />
                                                        </el-select>
                                                    </td>
                                                    <td>
                                                        <el-tag v-if="mapping[header]" :type="getMappingTagType(mapping[header])" size="small" effect="plain">
                                                            <i class="fas fa-check"></i> Mapped
                                                        </el-tag>
                                                        <el-tag v-else type="info" size="small" effect="plain">Unmapped</el-tag>
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <!-- Right: Import Summary -->
                                <div class="csbup_summary_sidebar">
                                    <div class="csbup_summary_card">
                                        <h4><i class="fas fa-file-csv"></i> Import Summary</h4>
                                        <div class="csbup_summary_row"><span>File Name</span><strong>{{ selectedFile?.name }}</strong></div>
                                        <div class="csbup_summary_row"><span>Total Rows</span><strong>{{ fileDetails.rows.toLocaleString() }}</strong></div>
                                        <div class="csbup_summary_row"><span>Mapped Columns</span><strong>{{ Object.values(mapping).filter(v => v).length }} / {{ fileDetails.columns }}</strong></div>
                                    </div>
                                    <div class="csbup_summary_card">
                                        <h4><i class="fas fa-chart-pie"></i> Row Validation</h4>
                                        <div class="csbup_summary_row csbup_valid_stat"><span>Valid Rows</span><strong>{{ fileDetails.validRows.toLocaleString() }}</strong></div>
                                        <div class="csbup_summary_row csbup_dup_stat"><span>Duplicates</span><strong>{{ fileDetails.duplicates }}</strong></div>
                                        <div class="csbup_summary_row csbup_invalid_stat"><span>Invalid</span><strong>{{ fileDetails.invalidRows }}</strong></div>
                                        <div class="csbup_summary_row csbup_empty_stat"><span>Empty</span><strong>{{ fileDetails.emptyRows }}</strong></div>
                                        <el-progress :percentage="Math.round((fileDetails.validRows / fileDetails.rows) * 100) || 0" :stroke-width="6" status="success" class="csbup_summary_progress"></el-progress>
                                        <p class="csbup_progress_text">{{ Math.round((fileDetails.validRows / fileDetails.rows) * 100) || 0 }}% ready for import</p>
                                    </div>
                                    
                                    <el-alert v-if="!isStep2Valid" type="error" :closable="false" show-icon style="margin-top: 10px;">
                                        <template #title>Missing Required Mapping</template>
                                        Email, First Name, and Last Name must be mapped to proceed.
                                    </el-alert>
                                </div>
                            </div>
                        </div>

                        <!-- ========== STEP 3: REVIEW & SETTINGS ========== -->
                        <div v-if="currentStep === 2" class="csbup_step_content">
                            <div class="csbup_two_col_layout">
                                <!-- Left: Review Mapping -->
                                <div class="csbup_mapping_section">
                                    <h3><i class="fas fa-tasks"></i> Review Column Mapping</h3>
                                    <p>Verify your column assignments before proceeding.</p>
                                    <div class="csbup_mapping_table_wrap">
                                        <table class="csbup_mapping_table">
                                            <thead>
                                                <tr><th>CSV Header</th><th>Assigned Field</th><th>Status</th></tr>
                                            </thead>
                                            <tbody>
                                                <tr v-for="header in fileDetails.headers" :key="header">
                                                    <td><strong>{{ header }}</strong></td>
                                                    <td>
                                                        <el-tag v-if="mapping[header]" type="primary" size="small" effect="light">
                                                            {{ targetFields.find(f => f.key === mapping[header])?.label || mapping[header] }}
                                                        </el-tag>
                                                        <span v-else class="csbup_unmapped">Skipped</span>
                                                    </td>
                                                    <td>
                                                        <el-tag :type="mapping[header] ? 'success' : 'info'" size="small" effect="plain">
                                                            {{ mapping[header] ? 'Mapped' : 'Ignored' }}
                                                        </el-tag>
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                    <el-alert type="warning" dark :closable="false" show-icon class="csbup_step3_alert">
                                        <template #title>Final Step</template>Clicking Import will process the data. This action cannot be undone.
                                        
                                    </el-alert>
                                </div>

                                <!-- Right: Settings -->
                                <div class="csbup_summary_sidebar">
                                    <div class="csbup_summary_card">
                                        <h4><i class="fas fa-chart-pie"></i> Import Summary</h4>
                                        <div class="csbup_summary_row"><span>File Name</span><strong>{{ selectedFile?.name }}</strong></div>
                                        <div class="csbup_summary_row"><span>Total Rows</span><strong>{{ fileDetails.rows.toLocaleString() }}</strong></div>
                                        <div class="csbup_summary_row csbup_valid_stat"><span>Valid Rows</span><strong>{{ fileDetails.validRows.toLocaleString() }}</strong></div>
                                    </div>
                                    
                                    <div class="csbup_summary_card csbup_settings_card">
                                        <h4><i class="fas fa-cog"></i> Import Settings 
                                        </h4>
                                        <div class="csbup_setting_item">
                                            <label style="margin-right: 10px;">Duplicates</label>
                                            <el-radio-group v-model="importSettings.duplicateHandling" size="small">
                                                <el-radio-button label="skip"> <el-tooltip content="Skip duplicate emails" placement="top">
                                                    Skip </el-tooltip> </el-radio-button>
                                                <el-radio-button label="overwrite"> <el-tooltip max-width="200" content="Overwrite existing emails row with new data" placement="top">
                                                    Overwrite </el-tooltip> </el-radio-button>
                                                <el-radio-button label="keep_both"> <el-tooltip max-width="200" content="Keep both rows emailid will be changed with a unique identifier (Not recommended)" placement="top">
                                                    Keep Both </el-tooltip> </el-radio-button>
                                            </el-radio-group>
                                        </div>
                                        <div class="csbup_setting_item">
                                            <label> Update Existing Records <el-tooltip content="Update existing subscriber records with new data" placement="top">
                                                <i class="fas fa-info-circle"></i>
                                            </el-tooltip></label>
                                            <el-switch v-model="importSettings.updateExisting" active-text="Yes" inactive-text="No"></el-switch>
                                        </div>
                                        <div class="csbup_setting_item">
                                            <label><i class="fas fa-list"></i> Assign to Lists (Optional)</label>
                                            <el-select v-model="selectedLists" multiple placeholder="Select lists..." size="small" style="width: 100%">
                                                <el-option v-for="list in availableLists" :key="list.id" :label="list.name" :value="list.id" />
                                            </el-select>
                                        </div>
                                        <div class ="csbup_setting_item">
                                            <label><i class ="fas fa-tags"></i> Assign Tags (Optional)</label>
                                            <el-select v-model="selectedTags" multiple placeholder="Select Tags..." size="small" style="width: 100%">
                                                <el-option v-for="tag in availableTags" :key="tag.id" :label="tag.name" :value="tag.id" />
                                            </el-select>
                                        </div>

                                        <div class ="csbup_setting_item">
                                            <label><i class="fas fa-info-circle"></i> New subscriber status</label>
                                            <el-select v-model="importSettings.newSubscriberStatus" placeholder="Select status..." size="small" style="width: 100%">
                                                <el-tooltip content="Select the status for new subscribers" placement="top">
                                                <el-option label="Active" value="active"></el-option>
                                                <el-option label="Pending" value="pending"></el-option>
                                                <el-option label="Unsubscribed" value="unsubscribed"></el-option>
                                                <el-option label="Bounced" value="bounced"></el-option>
                                                <el-option label="Complained" value="complained"></el-option>
                                        
                                            </el-select>
                                        </div>
                                        
                                        <div class="csbup_setting_item">
                                            <label><i class="fas fa-info-circle"></i> Trigger Automation (lists and tags related events)</label>
                                            <el-switch v-model="importSettings.triggerAutomation" active-text="Yes" inactive-text="No"></el-switch>
                                        </div>

                                        <div class="csbup_setting_item">
                                            <label><i class="fas fa-info-circle"></i> Create new Lists and tags if not exists</label>
                                            <el-switch v-model="importSettings.createNewListsAndTags" active-text="Yes" inactive-text="No"></el-switch>
                                        </div>

                                    </div>
                                    
                                </div>
                            </div>
                        </div>

                        <!-- ========== STEP 4: IMPORT RESULT ========== -->
                        <div v-if="currentStep === 3" class="csbup_step_content">
                            <div class="csbup_two_col_layout">
                                <!-- Left: Result Details Table -->
                                <div class="csbup_mapping_section">
                                    <h3><i class="fas fa-list-alt"></i> Import Details</h3>
                                    <p>Breakdown of the import process.</p>
                                    <div class="csbup_mapping_table_wrap">
                                        <table class="csbup_mapping_table csbup_result_table">
                                            <thead>
                                                <tr><th>Row #</th><th>Email</th><th>Status</th><th>Reason</th></tr>
                                            </thead>
                                            <tbody>
                                                <tr v-for="(row, idx) in importResult.details" :key="idx">
                                                    <td>{{ row.row }}</td>
                                                    <td>{{ row.email }}</td>
                                                    <td>
                                                        <el-tag :type="getStatusTagType(row.status)" size="small" effect="light">
                                                            <i :class="getStatusIcon(row.status)"></i> {{ row.status }}
                                                        </el-tag>
                                                    </td>
                                                    <td>{{ row.message }}</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <!-- Right: Result Summary -->
                                <div class="csbup_summary_sidebar">
                                    <div class="csbup_summary_card csbup_result_main_card">
                                        <div class="csbup_result_icon"><i class="fas fa-check-circle"></i></div>
                                        <h3>Import Completed</h3>
                                        <div class="csbup_summary_row"><span>Total Rows Processed</span><strong>{{ fileDetails.rows.toLocaleString() }}</strong></div>
                                        <el-progress :percentage="importResult.successRate" :stroke-width="8" status="success" class="csbup_result_progress"></el-progress>
                                        <h4>{{ importResult.successRate }}% Success Rate</h4>
                                    </div>
                                    
                                    <div class="csbup_summary_card csbup_result_stats">

                                        <div class="csbup_stat_box csbup_valid_stat">
                                            <div class="csbup_stat_top"><i class="fas fa-check-circle"></i><strong>{{ importResult.imported }}</strong></div>
                                            <span>Imported</span>
                                        </div>

                                        <div class="csbup_stat_box csbup_dup_stat">
                                            <div class="csbup_stat_top"><i class="fas fa-copy"></i><strong>{{ importResult.duplicates }}</strong></div>
                                            <span>Duplicates</span>
                                        </div>

                                        <div class="csbup_stat_box csbup_invalid_stat">
                                            <div class="csbup_stat_top"><i class="fas fa-times-circle"></i><strong>{{ importResult.invalid }}</strong></div>
                                            <span>Invalid</span>
                                        </div>

                                        <div class="csbup_stat_box csbup_empty_stat">
                                            <div class="csbup_stat_top"><i class="fas fa-minus-circle"></i><strong>{{ importResult.empty }}</strong></div>
                                            <span>Empty</span>
                                        </div>

                                        <div class="csbup_stat_box csbup_error_stat">
                                            <div class="csbup_stat_top"><i class="fas fa-exclamation-triangle"></i><strong>{{ importResult.error_count }}</strong></div>
                                            <span>Errors</span>
                                        </div>

                                        <div class="csbup_stat_box csbup_automation_stat">
                                            <div class="csbup_stat_top"><i class="fas fa-bolt"></i><strong>{{ importResult.automation_fired }}</strong></div>
                                            <span>Triggered</span>
                                        </div>

                                        <div class="csbup_stat_box csbup_list_stat">
                                            <div class="csbup_stat_top"><i class="fas fa-list"></i><strong>{{ importResult.lists_created }}</strong></div>
                                            <span>Lists</span>
                                        </div>

                                        <div class="csbup_stat_box csbup_tag_stat">
                                            <div class="csbup_stat_top"><i class="fas fa-tags"></i><strong>{{ importResult.tags_created }}</strong></div>
                                            <span>Tags</span>
                                        </div>

                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Footer -->
                    <template #footer>
                        <div class="csbup_dialog_footer">
                            <el-button v-if="currentStep > 0 && currentStep < 3" @click="prevStep"><i class="fas fa-arrow-left"></i> Back</el-button>
                            <el-button v-if="currentStep === 0" @click="handleClose">Cancel</el-button>
                            <el-button v-if="currentStep === 0" type="primary" @click="nextStep" :disabled="!isStep1Valid" :loading="isParsing"><i class="fas fa-arrow-right"></i> Next</el-button>
                            <el-button v-if="currentStep === 1" type="primary" @click="nextStep" :disabled="!isStep2Valid"><i class="fas fa-arrow-right"></i> Next</el-button>
                            <el-button v-if="currentStep === 2" type="primary" @click="handleImport" :loading="importing"><i class="fas fa-upload"></i> Import Subscribers</el-button>
                            <el-button v-if="currentStep === 3" @click="handleClose"><i class="fas fa-times"></i> Close</el-button>
                            <el-button v-if="currentStep === 3" type="primary" @click="startNewImport"><i class="fas fa-redo"></i> Start New Import</el-button>
                        </div>
                    </template>
                </el-dialog>
            `,

            props: {
                visible: Boolean,
                availableLists: Array,
                availableTags: Array
            },

            emits: ['import', 'close'],

            setup(props, { emit }) {
                const currentStep = ref(0);
                const fileInput = ref(null);
                const isDragging = ref(false);
                const selectedFile = ref(null);
                const isParsing = ref(false);
                const parseProgress = ref(0);
                const importing = ref(false);
                const selectedLists = ref([]);
                const selectedTags = ref([]);
                const fileDetails = reactive({
                    rows: 0, columns: 0, headers: [], sampleRow: [],
                    validRows: 0, duplicates: 0, invalidRows: 0, emptyRows: 0
                });

                const mapping = reactive({});
                const importSettings = reactive({
                    duplicateHandling: 'skip',
                    updateExisting: false,
                    newSubscriberStatus: 'active',
                    triggerAutomation: false,
                    createNewListsAndTags: false
                });

                const importResult = reactive({
                    imported: 0, duplicates: 0, invalid: 0, empty: 0, successRate: 0, details: [] , errors: [],error_count: 0 ,automation_fired: 0,lists_created: 0, tags_created: 0
                });

                const targetFields = [
                    // Core fields
                    { key: 'email', label: 'Email Address' },
                    { key: 'prefix', label: 'Prefix / Title' },
                    { key: 'full_name', label: 'Full Name' },
                    { key: 'first_name', label: 'First Name' },
                    { key: 'last_name', label: 'Last Name' },
                    { key: 'phone', label: 'Phone Number' },

                    // Subscriber metadata
                    { key: 'status', label: 'Status' },
                    { key: 'contact_type', label: 'Contact Type' },
                    { key: 'lifetime_value', label: 'Lifetime Value' },

                    // Address
                    { key: 'address_1', label: 'Address Line 1' },
                    { key: 'address_2', label: 'Address Line 2' },
                    { key: 'city', label: 'City' },
                    { key: 'state', label: 'State / Province' },
                    { key: 'postal_code', label: 'Postal Code' },
                    { key: 'country', label: 'Country' },
                    { key: 'country_code', label: 'Country Code' },

                    // Location
                    { key: 'latitude', label: 'Latitude' },
                    { key: 'longitude', label: 'Longitude' },
                    { key: 'timezone', label: 'Timezone' },

                    // Personal
                    { key: 'date_of_birth', label: 'Date of Birth' },
                    { key: 'avatar_url', label: 'Avatar URL' },

                    // Tracking
                    { key: 'referrer', label: 'Referrer' },
                    { key: 'ip_address', label: 'IP Address' },

                    // Dates
                    { key: 'subscribed_at', label: 'Subscribed At' },
                    { key: 'confirmed_at', label: 'Confirmed At' },
                    { key: 'unsubscribed_at', label: 'Unsubscribed At' },
                    { key: 'last_activity_at', label: 'Last Activity At' },
                    { key: 'last_activity', label: 'Last Activity' },

                    // Organization
                    { key: 'lists', label: 'Lists' },
                    { key: 'tags', label: 'Tags' },
                ];

                const validationItems = reactive([
                    { key: 'file_format', label: 'File Format', description: 'Must be .csv', icon: 'fas fa-file-csv', status: 'pending', validate: (f) => f.name.toLowerCase().endsWith('.csv') },
                    { key: 'file_size', label: 'File Size', description: 'Max 10 MB', icon: 'fas fa-weight-hanging', status: 'pending', validate: (f) => f.size <= 10485760 },
                    { key: 'has_headers', label: 'Headers Found', description: 'First row is headers', icon: 'fas fa-heading', status: 'pending', validate: () => fileDetails.headers.length > 0 },
                    { key: 'has_rows', label: 'Data Rows', description: 'Contains data', icon: 'fas fa-list-ol', status: 'pending', validate: () => fileDetails.rows > 0 },
                    { key: 'email_col', label: 'Email Column', description: 'Email column detected', icon: 'fas fa-at', status: 'pending', validate: () => Object.values(mapping).includes('email') }
                ]);

                const isStep1Valid = computed(() => validationItems.every(i => i.status === 'valid'));
                
                const isimportfinised = ref(false);

                // Fix: Check the mapped values instead of keys
                const isStep2Valid = computed(() => {
                    const mappedValues = Object.values(mapping);
                    return mappedValues.includes('email') && mappedValues.includes('first_name') && mappedValues.includes('last_name');
                });

                // Helper to clean BOM characters from CSV headers
                const cleanKey = (key) => key.replace(/^\uFEFF/, '');

                const formatFileSize = (bytes) => {
                    if (!bytes) return '0 B';
                    const k = 1024; const sizes = ['B', 'KB', 'MB', 'GB'];
                    const i = Math.floor(Math.log(bytes) / Math.log(k));
                    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
                };

                const triggerFileInput = () => fileInput.value.click();

                const handleFileDrop = (e) => {
                    isDragging.value = false;
                    const file = e.dataTransfer.files[0];
                    if (file) processFile(file);
                };

                const handleFileSelect = (e) => {
                    const file = e.target.files[0];
                    if (file) processFile(file);
                };

                const removeFile = () => {
                    selectedFile.value = null;
                    Object.assign(fileDetails, { rows: 0, columns: 0, headers: [], sampleRow: [], validRows: 0, duplicates: 0, invalidRows: 0, emptyRows: 0 });
                    Object.keys(mapping).forEach(k => delete mapping[k]);
                    validationItems.forEach(v => v.status = 'pending');
                    if (fileInput.value) fileInput.value.value = '';
                };

                const processFile = async (file) => {
                    selectedFile.value = file;
                    isParsing.value = true;
                    parseProgress.value = 20;
                    Object.assign(fileDetails, { rows: 0, columns: 0, headers: [], sampleRow: [], validRows: 0, duplicates: 0, invalidRows: 0, emptyRows: 0 });
                    Object.keys(mapping).forEach(k => delete mapping[k]);
                    validationItems.forEach(v => v.status = 'pending');

                    Papa.parse(file, {
                        header: true,
                        preview: 5000, 
                        skipEmptyLines: true,
                        complete: (results) => {
                            parseProgress.value = 60;
                            
                            const originalFields = results.meta.fields || [];
                            fileDetails.headers = originalFields.map(cleanKey);
                            fileDetails.columns = fileDetails.headers.length;
                            
                            if (results.data.length > 0) {
                                fileDetails.sampleRow = fileDetails.headers.map(h => {
                                    const origKey = originalFields.find(ok => cleanKey(ok) === h);
                                    return results.data[0][origKey] || '—';
                                });
                            }
                            
                            fileDetails.rows = results.data.length;
                            
                            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                            const emails = new Set();
                            let valid = 0, dup = 0, invalid = 0, empty = 0;

                            results.data.forEach(row => {
                                const emailOrigKey = Object.keys(row).find(k => cleanKey(k).toLowerCase().replace(/[^a-z0-9]/g, '').includes('email'));
                                const email = emailOrigKey ? row[emailOrigKey] : '';
                                
                                if (!email || !email.trim()) { empty++; }
                                else if (!emailRegex.test(email)) { invalid++; }
                                else if (emails.has(email.trim().toLowerCase())) { dup++; }
                                else { valid++; emails.add(email.trim().toLowerCase()); }
                            });

                            fileDetails.validRows = valid;
                            fileDetails.duplicates = dup;
                            fileDetails.invalidRows = invalid;
                            fileDetails.emptyRows = empty;

                            parseProgress.value = 80;

                            // Auto-map Enhanced
                            fileDetails.headers.forEach(header => {
                                const h = header.toLowerCase().replace(/[^a-z0-9]/g, '');
                                let match = null;

                                if (h.includes('email') || h === 'emailaddress') match = 'email';
                                else if (h.includes('prefix') || h === 'title' || h === 'salutation') match = 'prefix';
                                else if (h.includes('fullname') || h === 'name' || h === 'contactname') match = 'full_name';
                                else if (h.includes('firstname') || h === 'fname' || h === 'givenname') match = 'first_name';
                                else if (h.includes('lastname') || h === 'lname' || h === 'surname' || h === 'familyname') match = 'last_name';
                                else if (h.includes('phone') || h === 'mobile' || h === 'telephone') match = 'phone';
                                else if (h === 'status') match = 'status';
                                else if (h.includes('contacttype') || h === 'type') match = 'contact_type';
                                else if (h.includes('lifetimevalue') || h === 'ltv') match = 'lifetime_value';
                                else if (h.includes('address1') || h === 'address' || h === 'street') match = 'address_1';
                                else if (h.includes('address2') || h === 'unit' || h === 'apt') match = 'address_2';
                                else if (h === 'city') match = 'city';
                                else if (h === 'state' || h === 'province' || h === 'region') match = 'state';
                                else if (h.includes('postalcode') || h === 'zip' || h === 'zipcode' || h === 'postcode') match = 'postal_code';
                                else if (h === 'country') match = 'country';
                                else if (h.includes('countrycode') || h === 'cc') match = 'country_code';
                                else if (h === 'lat' || h === 'latitude') match = 'latitude';
                                else if (h === 'lon' || h === 'lng' || h === 'longitude') match = 'longitude';
                                else if (h.includes('timezone') || h === 'tz') match = 'timezone';
                                else if (h.includes('dateofbirth') || h === 'dob' || h === 'birthday') match = 'date_of_birth';
                                else if (h.includes('avatar') || h === 'picture') match = 'avatar_url';
                                else if (h.includes('referrer') || h === 'ref' || h === 'source') match = 'referrer';
                                else if (h.includes('ipaddress') || h === 'ip') match = 'ip_address';
                                else if (h.includes('subscribedat') || h === 'subscribe_date') match = 'subscribed_at';
                                else if (h.includes('confirmedat') || h === 'confirm_date') match = 'confirmed_at';
                                else if (h.includes('unsubscribedat') || h === 'unsubscribe_date') match = 'unsubscribed_at';
                                else if (h.includes('lastactivityat') || h === 'last_active') match = 'last_activity_at';
                                else if (h.includes('lastactivity')) match = 'last_activity';
                                else if (h === 'list' || h === 'lists') match = 'lists';
                                else if (h === 'tag' || h === 'tags') match = 'tags';
                                
                                if (match !== null) mapping[header] = match;
                            });

                            // Run validation sequence
                            runValidation(file);
                            isParsing.value = false;
                            parseProgress.value = 100;
                        },
                        error: () => { 
                            isParsing.value = false; 
                            ElNotification({ title: 'Parse Error', message: 'Could not read the CSV file.', type: 'error' });
                        }
                    });
                };

                const runValidation = (file) => {
                    validationItems.forEach(item => {
                        item.status = item.validate(file) ? 'valid' : 'invalid';
                    });
                };

                const isFieldMapped = (fieldKey, currentHeader) => {
                    return Object.entries(mapping).some(([key, val]) => key !== currentHeader && val === fieldKey);
                };

                const getMappingTagType = (fieldKey) => {
                    if (fieldKey === 'email' || fieldKey === 'first_name' || fieldKey === 'last_name') return 'success';
                    return 'primary';
                };

                const nextStep = () => { if (currentStep.value < 3) currentStep.value++; };
                const prevStep = () => { if (currentStep.value > 0) currentStep.value--; };

                const handleImport = async () => {
                    if (!selectedFile.value) return;
                    importing.value = true;

                    const formData = new FormData();
                    formData.append('action', 'ccspmailer_admin_action');
                    formData.append('admin_action', 'import_subscribers_vue');
                    formData.append('nonce', ccspmailer_admin.nonce);
                    formData.append('csv_file', selectedFile.value);
                    formData.append('mapping', JSON.stringify(mapping));
                    formData.append('settings', JSON.stringify(importSettings));
                    selectedLists.value.forEach(id => formData.append('lists[]', id));
                    selectedTags.value.forEach(id => formData.append('tags[]', id));

                    try {
                        const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', { method: 'POST', body: formData });
                        const data = await response.json();

                        if (data.success) {
                            const res = data.data;
                            importResult.imported = res.imported || 0;
                            importResult.duplicates = res.duplicates || 0;
                            importResult.invalid = res.invalid_rows || 0;
                            importResult.empty = res.empty || 0;
                            importResult.details = res.details || [];
                            importResult.errors = res.errors || [];
                            importResult.error_count = res.error_count || 0;
                            importResult.automation_fired = res.stats.automation_fired || 0;
                            importResult.lists_created = res.stats.lists_created || 0;
                            importResult.tags_created = res.stats.tags_created || 0;
                            
                            const totalAttempted = importResult.imported + importResult.duplicates + importResult.invalid + importResult.empty;
                            importResult.successRate = totalAttempted > 0 ? Math.round((importResult.imported / totalAttempted) * 100) : 0;

                            currentStep.value = 3; 
                            isimportfinised.value = true;
                            emit('import');
                        } else {
                            ElNotification({ title: 'Import Failed', message: data.data || 'Server error.', type: 'error', duration: 4000, position: 'bottom-right' });
                        }
                    } catch (error) {
                        ElNotification({ title: 'Error', message: 'An error occurred during import.', type: 'error', duration: 4000, position: 'bottom-right' });
                    } finally {
                        importing.value = false;
                        isimportfinised.value = true;
                    }
                };

                const startNewImport = () => {
                    currentStep.value = 0;
                    removeFile();
                    selectedLists.value = [];
                    selectedTags.value = [];
                    Object.assign(importSettings, { duplicateHandling: 'skip', updateExisting: false ,newSubscriberStatus: 'active', triggerAutomation: false ,createNewListsAndTags: false });
                    Object.assign(importResult, { imported: 0, duplicates: 0, invalid: 0, empty: 0, successRate: 0, details: [] });
                };

                const handleClose = () => {
                    startNewImport();
                    emit('close');
                };

                const getStatusTagType = (status) => {
                    const map = { Imported: 'success', Duplicate: 'warning', Invalid: 'danger', Empty: 'info' };
                    return map[status] || 'info';
                };

                const getStatusIcon = (status) => {
                    const map = { Imported: 'fas fa-check', Duplicate: 'fas fa-clone', Invalid: 'fas fa-times', Empty: 'fas fa-ban' };
                    return map[status] || 'fas fa-question';
                };

                return {
                    currentStep, fileInput, isDragging, selectedFile, isParsing, parseProgress, importing,
                    selectedLists, selectedTags, fileDetails, mapping, importSettings, importResult, targetFields, validationItems, isStep1Valid, isStep2Valid,isimportfinised,
                    triggerFileInput, handleFileDrop, handleFileSelect, removeFile, nextStep, prevStep, handleImport, startNewImport, handleClose, formatFileSize, isFieldMapped, getMappingTagType, getStatusTagType, getStatusIcon
                };
            }
        };

        /**
         * Add/Edit Subscriber Modal Component
         */
        const AddSubscriberModal = {
            template: `
                <el-dialog
                    :model-value="visible"
                    :title="isEdit ? 'Edit Subscriber' : 'Add New Subscriber'"
                    width="600px"
                    top="8vh"
                    @close="handleClose"
                    @update:model-value="(val) => !val && handleClose()"
                    class="subsmodal-addsubs"
                >
                    <div v-if="loadingData" style="text-align: center; padding: 40px;">
                        <div style="font-size: 24px; color: #0ea5e9; margin-bottom: 12px;">
                            <i class="fas fa-spinner fa-spin"></i>
                        </div>
                        <p style="color: #64748b;">Loading subscriber data...</p>
                    </div>

                    <el-form v-if="!loadingData" :model="form" label-width="140px" @submit.prevent="handleSubmit">
                        <el-form-item label="Email" required>
                            <el-input
                                v-model="form.email"
                                type="email"
                                placeholder="subscriber@example.com"
                                clearable
                            ></el-input>
                        </el-form-item>

                        <el-form-item label="First Name">
                            <el-input
                                v-model="form.first_name"
                                placeholder="John"
                                clearable
                            ></el-input>
                        </el-form-item>

                        <el-form-item label="Last Name">
                            <el-input
                                v-model="form.last_name"
                                placeholder="Doe"
                                clearable
                            ></el-input>
                        </el-form-item>

                        <el-form-item label="Phone">
                            <el-input
                                v-model="form.phone"
                                placeholder="+1234567890"
                                clearable
                            ></el-input>
                        </el-form-item>

                        <el-form-item label="Status">
                            <el-select v-model="form.status" placeholder="Select status">
                                <el-option label="Active" value="active"></el-option>
                                <el-option label="Pending" value="pending"></el-option>
                                <el-option label="Unsubscribed" value="unsubscribed"></el-option>
                                <el-option label="Bounced" value="bounced"></el-option>
                                <el-option label="Complained" value="complained"></el-option>
                            </el-select>
                        </el-form-item>

                        <el-form-item label="Contact Type">
                            <el-select v-model="form.contact_type" placeholder="Select type">
                                <el-option label="Subscriber" value="subscriber"></el-option>
                                <el-option label="Customer" value="customer"></el-option>
                                <el-option label="Lead" value="lead"></el-option>
                            </el-select>
                        </el-form-item>

                        <el-form-item label="Lifetime Value">
                            <el-input-number
                                v-model="form.life_time_value"
                                :min="0"
                                :step="0.01"
                                placeholder="0.00"
                            ></el-input-number>
                        </el-form-item>

                        <el-form-item label="Lists">
                            <el-select
                                v-model="form.lists"
                                multiple
                                placeholder="Select lists..."
                                clearable
                            >
                                <el-option
                                    v-for="list in availableLists"
                                    :key="list.id"
                                    :label="list.name"
                                    :value="list.id"
                                ></el-option>
                            </el-select>
                        </el-form-item>

                        <el-form-item label="Tags">
                            <el-select
                                v-model="form.tags"
                                multiple
                                placeholder="Select tags..."
                                clearable
                            >
                                <el-option
                                    v-for="tag in availableTags"
                                    :key="tag.id"
                                    :label="tag.name"
                                    :value="tag.id"
                                ></el-option>
                            </el-select>
                        </el-form-item>
                    </el-form>

                    <template #footer>
                        <el-button @click="handleClose">Cancel</el-button>
                        <el-button type="primary" @click="handleSubmit" :loading="submitting">
                            {{ isEdit ? 'Update Subscriber' : 'Add Subscriber' }}
                        </el-button>
                    </template>
                </el-dialog>
            `,

            props: {
                visible: Boolean,
                editingSubscriber: Object,
                availableLists: Array,
                availableTags: Array
            },

            emits: ['save', 'close'],

            setup(props, { emit }) {
                const submitting = ref(false);
                const loadingData = ref(false);
                const isEdit = ref(false);
                const form = reactive({
                    id: null,
                    email: '',
                    first_name: '',
                    last_name: '',
                    phone: '',
                    status: 'active',
                    contact_type: 'subscriber',
                    life_time_value: 0,
                    lists: [],
                    tags: []
                });

                const handleSubmit = async () => {
                    if (!form.email.trim()) {
                        ElNotification({
                            title: 'Validation Error',
                            message: 'Please enter an email address.',
                            type: 'error',
                            duration: 3000,
                            position: 'bottom-right',
                        });
                        
                        return;
                    }

                    submitting.value = true;

                    try {
                        const formData = new URLSearchParams({
                            action: 'ccspmailer_admin_action',
                            admin_action: isEdit.value ? 'edit_subscriber_vue' : 'add_subscriber_vue',
                            nonce: ccspmailer_admin.nonce,
                            subscriber_id: form.id || 0,
                            email: form.email,
                            first_name: form.first_name,
                            last_name: form.last_name,
                            phone: form.phone,
                            status: form.status,
                            contact_type: form.contact_type,
                            life_time_value: form.life_time_value
                        });

                        form.lists.forEach(listId => {
                            formData.append('lists[]', listId);
                        });

                        form.tags.forEach(tagId => {
                            formData.append('tags[]', tagId);
                        });

                        const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                            method: 'POST',
                            body: formData
                        });

                        const data = await response.json();

                        if (data.success) {

                            ElNotification({
                                title: isEdit.value ? 'Subscriber Updated' : 'Subscriber Added',
                                message:  data.data || (isEdit.value ? 'Subscriber updated successfully.' : 'Subscriber added successfully.'),
                                type: 'success',
                                duration: 3000,
                                position: 'bottom-right',
                            });

                            
                            emit('save');
                            handleClose();
                        } else {
                            ElNotification({
                                title: 'Error',
                                message: data.data || 'Failed to save subscriber',
                                type: 'error',
                                duration: 3000,
                                position: 'bottom-right',
                            });
                        }
                    } catch (error) {
                        console.error('Error saving subscriber:', error);
                        ElNotification({
                            title: 'Error',
                            message: 'An error occurred while saving',
                            type: 'error',
                            duration: 3000,
                            position: 'bottom-right',
                        });
                    } finally {
                        submitting.value = false;
                    }
                };

                const handleClose = () => {
                    resetForm();
                    emit('close');
                };

                const resetForm = () => {
                    form.id = null;
                    form.email = '';
                    form.first_name = '';
                    form.last_name = '';
                    form.phone = '';
                    form.status = 'active';
                    form.contact_type = 'subscriber';
                    form.life_time_value = 0;
                    form.lists = [];
                    form.tags = [];
                    isEdit.value = false;
                    loadingData.value = false;
                };

                const loadEditData = async (subscriberData) => {
                    if (!subscriberData || !subscriberData.id) {
                        return;
                    }

                    loadingData.value = true;
                    isEdit.value = true;

                    try {
                        form.id = subscriberData.id;
                        form.email = subscriberData.email || '';
                        form.first_name = subscriberData.first_name || '';
                        form.last_name = subscriberData.last_name || '';
                        form.phone = subscriberData.phone || '';
                        form.status = subscriberData.status || 'active';
                        form.contact_type = subscriberData.contact_type || 'subscriber';
                        form.life_time_value = parseFloat(subscriberData.life_time_value) || 0;
                        form.lists = subscriberData.list_ids ? subscriberData.list_ids.split(',').map(Number) : [];
                        form.tags = subscriberData.tag_ids ? subscriberData.tag_ids.split(',').map(Number) : [];
                    } catch (error) {
                        console.error('Error loading edit data:', error);

                            ElNotification({
                                title: 'Error',
                                message: 'Failed to load subscriber data. Please try again.',
                                type: 'error',
                                duration: 3000,
                                position: 'bottom-right',
                            });

                    } finally {
                        loadingData.value = false;
                    }
                };

                watch(() => props.editingSubscriber, (newVal) => {
                    if (newVal && newVal.id && props.visible) {
                        loadEditData(newVal);
                    }
                }, { deep: true });

                watch(() => props.visible, (newVal) => {
                    if (newVal && props.editingSubscriber && props.editingSubscriber.id) {
                        loadEditData(props.editingSubscriber);
                    } else if (newVal) {
                        resetForm();
                    }
                });

                return {
                    form,
                    submitting,
                    isEdit,
                    loadingData,
                    handleSubmit,
                    handleClose
                };
            }
        };

        /**
         * START View Subscriber Details Page - Enhanced Dashboard Style
         */



        // --- Overview Tab Component ---
        const CpsdTabOverview = {
            template: `
                <div class="tab_overview_grid">
                    <div class="tab_overview_card">
                        <div class="tab_overview_card_header">
                            <h3><i class="fas fa-user-circle text-primary"></i> Personal Information</h3>
                            <el-button type="primary" link @click="openEditModal('personal')"><i class="fas fa-edit"></i> Edit</el-button>
                        </div>
                        <div class="tab_overview_card_body">
                            <div class="tab_overview_info_row"><span class="label">Prefix:</span><span class="value">{{ subscriber.prefix || '-' }}</span></div>
                            <div class="tab_overview_info_row"><span class="label">First Name:</span><span class="value">{{ subscriber.first_name }}</span></div>
                            <div class="tab_overview_info_row"><span class="label">Last Name:</span><span class="value">{{ subscriber.last_name }}</span></div>
                            <div class="tab_overview_info_row"><span class="label">Email:</span><span class="value">{{ subscriber.email }}</span></div>
                            <div class="tab_overview_info_row"><span class="label">Phone:</span><span class="value">{{ subscriber.phone || '-' }}</span></div>
                            <div class="tab_overview_info_row"><span class="label">Date of Birth:</span><span class="value">{{ subscriber.dob || '-' }}</span></div>
                        </div>
                    </div>

                    <div class="tab_overview_card">
                        <div class="tab_overview_card_header">
                            <h3><i class="fas fa-map-marker-alt text-danger"></i> Address Information</h3>
                            <el-button type="primary" link @click="openEditModal('address')"><i class="fas fa-edit"></i> Edit</el-button>
                        </div>
                        <div class="tab_overview_card_body">
                            <div class="tab_overview_info_row"><span class="label">Address Line 1:</span><span class="value">{{ subscriber.address?.line1 || '-' }}</span></div>
                            <div class="tab_overview_info_row"><span class="label">Address Line 2:</span><span class="value">{{ subscriber.address?.line2 || '-' }}</span></div>
                            <div class="tab_overview_info_row"><span class="label">City:</span><span class="value">{{ subscriber.address?.city || '-' }}</span></div>
                            <div class="tab_overview_info_row"><span class="label">State:</span><span class="value">{{ subscriber.address?.state || '-' }}</span></div>
                            <div class="tab_overview_info_row"><span class="label">Zip Code:</span><span class="value">{{ subscriber.address?.zip || '-' }}</span></div>
                            <div class="tab_overview_info_row"><span class="label">Country:</span><span class="value">{{ subscriber.address?.country || '-' }}</span></div>
                        </div>
                    </div>

                    <!-- New Subscriber Preferences Block -->
                    <div class="cprtdb-pref-block">
                        <div class="cprtdb-pref-block__header">
                            <div class="cprtdb-pref-block__title-wrap">
                            <!-- Removed icon for aesthetic -->
                               <!-- <div class="cprtdb-pref-block__icon">
                                    <i class="fas fa-sliders-h"></i>
                                </div>-->
                                <div>
                                    <h3 class="cprtdb-pref-block__title">Subscriber Preferences</h3>
                                    <p class="cprtdb-pref-block__subtitle">Communication, content & delivery preferences</p>
                                </div>
                            </div>
                            <div class="cprtdb-pref-block__status">
                                <span class="cprtdb-pref-status-chip" :class="isPaused ? 'is-paused' : (isUnsubscribed ? 'is-unsubscribed' : 'is-active')">
                                    <i :class="statusIcon"></i> {{ statusLabel }}
                                </span>
                            </div>
                        </div>

                        <div class="cprtdb-pref-block__body">
                            <!-- Communication Section -->
                            <div class="cprtdb-pref-section">
                                <div class="cprtdb-pref-section__head">
                                    <div class="cprtdb-pref-section__icon cprtdb-pref-section__icon--blue">
                                        <i class="fas fa-broadcast-tower"></i>
                                    </div>
                                    <div class="cprtdb-pref-section__heading">
                                        <h4>Communication</h4>
                                        <span>Channels & frequency</span>
                                    </div>
                                </div>
                                <div class="cprtdb-pref-section__content">
                                    <div class="cprtdb-pref-row">
                                        <div class="cprtdb-pref-row__label"><i class="fas fa-comments"></i> Channels</div>
                                        <div class="cprtdb-pref-row__value cprtdb-pref-tags">
                                            <template v-if="communicationChannels.length">
                                                <el-tag
                                                    v-for="ch in communicationChannels"
                                                    :key="ch"
                                                    :type="channelTagType(ch)"
                                                    effect="light"
                                                    
                                                    class="cprtdb-chip-tag"
                                                >
                                                    <i :class="channelIcon(ch)" class="cprtdb-chip-tag__icon"></i>
                                                    <span class="cprtdb-chip-tag__text">{{ formatChannelLabel(ch) }}</span>
                                                </el-tag>
                                            </template>
                                            <span v-else class="cprtdb-pref-empty">No channels selected</span>
                                        </div>
                                    </div>

                                    <div class="cprtdb-pref-row">
                                        <div class="cprtdb-pref-row__label"><i class="fas fa-clock"></i> Email Frequency</div>
                                        <div class="cprtdb-pref-row__value">
                                            <el-tag effect="plain"  type="info" class="cprtdb-chip-tag">
                                                <i class="fas fa-calendar-week cprtdb-chip-tag__icon"></i>
                                                <span class="cprtdb-chip-tag__text">{{ frequencyLabel || 'Not set' }}</span>
                                            </el-tag>
                                        </div>
                                    </div>

                                    <div class="cprtdb-pref-row">
                                        <div class="cprtdb-pref-row__label"><i class="fas fa-hourglass-half"></i> Email Time</div>
                                        <div class="cprtdb-pref-row__value">
                                            <el-tag effect="plain"  :type="emailTime === 'custom' ? 'success' : 'info'" class="cprtdb-chip-tag">
                                                <i class="fas fa-envelope-open-text cprtdb-chip-tag__icon"></i>
                                                <span class="cprtdb-chip-tag__text">{{ emailTime === 'custom' ? ('Custom · ' + (customEmailTime || '--:--')) : (emailTimeLabel || 'Not set') }}</span>
                                            </el-tag>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Content Preferences Section -->
                            <div class="cprtdb-pref-section">
                                <div class="cprtdb-pref-section__head">
                                    <div class="cprtdb-pref-section__icon cprtdb-pref-section__icon--purple">
                                        <i class="fas fa-th-large"></i>
                                    </div>
                                    <div class="cprtdb-pref-section__heading">
                                        <h4>Content Preferences</h4>
                                        <span>Categories, topics & product interests</span>
                                    </div>
                                </div>
                                <div class="cprtdb-pref-section__content">
                                    <div class="cprtdb-pref-row cprtdb-pref-row--stack">
                                        <div class="cprtdb-pref-row__label"><i class="fas fa-folder"></i> Categories</div>
                                        <div class="cprtdb-pref-row__value cprtdb-pref-tags">
                                            <template v-if="contentCategories.length">
                                                <el-tag
                                                    v-for="cat in contentCategories"
                                                    :key="'cat-'+cat"
                                                    effect="light"
                                                    
                                                    class="cprtdb-chip-tag cprtdb-chip-tag--category"
                                                >
                                                    <i class="fas fa-tag cprtdb-chip-tag__icon"></i>
                                                    <span class="cprtdb-chip-tag__text">{{ formatSlug(cat) }}</span>
                                                </el-tag>
                                            </template>
                                            <span v-else class="cprtdb-pref-empty">No categories selected</span>
                                        </div>
                                    </div>

                                    <div class="cprtdb-pref-row cprtdb-pref-row--stack">
                                        <div class="cprtdb-pref-row__label"><i class="fas fa-lightbulb"></i> Topics of Interest</div>
                                        <div class="cprtdb-pref-row__value cprtdb-pref-tags">
                                            <template v-if="contentTopics.length">
                                                <el-tag
                                                    v-for="topic in contentTopics"
                                                    :key="'top-'+topic"
                                                    effect="light"
                                                    round
                                                    type="success"
                                                    class="cprtdb-chip-tag"
                                                >
                                                    <i class="fas fa-hashtag cprtdb-chip-tag__icon"></i>
                                                    <span class="cprtdb-chip-tag__text">{{ formatSlug(topic) }}</span>
                                                </el-tag>
                                            </template>
                                            <span v-else class="cprtdb-pref-empty">No topics selected</span>
                                        </div>
                                    </div>

                                    <div class="cprtdb-pref-row cprtdb-pref-row--stack">
                                        <div class="cprtdb-pref-row__label"><i class="fas fa-box"></i> Product Interests</div>
                                        <div class="cprtdb-pref-row__value cprtdb-pref-tags">
                                            <template v-if="productInterests.length">
                                                <el-tag
                                                    v-for="prod in productInterests"
                                                    :key="'prod-'+prod"
                                                    effect="light"
                                                    
                                                    type="warning"
                                                    class="cprtdb-chip-tag"
                                                >
                                                    <i class="fas fa-cube cprtdb-chip-tag__icon"></i>
                                                    <span class="cprtdb-chip-tag__text">{{ formatSlug(prod) }}</span>
                                                </el-tag>
                                            </template>
                                            <span v-else class="cprtdb-pref-empty">No product interests selected</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="cprtdb-pref-section-dual">
                                <!-- Send Time Section -->
                                <div class="cprtdb-pref-section">
                                    <div class="cprtdb-pref-section__head">
                                        <div class="cprtdb-pref-section__icon cprtdb-pref-section__icon--green">
                                            <i class="fas fa-paper-plane"></i>
                                        </div>
                                        <div class="cprtdb-pref-section__heading">
                                            <h4>Send Time</h4>
                                            <span>Preferred delivery schedule</span>
                                        </div>
                                    </div>
                                    <div class="cprtdb-pref-section__content">
                                        <div class="cprtdb-pref-row">
                                            <div class="cprtdb-pref-row__label"><i class="fas fa-user-clock"></i> Preferred Time</div>
                                            <div class="cprtdb-pref-row__value">
                                                <el-tag effect="plain"  type="success" class="cprtdb-chip-tag">
                                                    <i class="fas fa-clock cprtdb-chip-tag__icon"></i>
                                                    <span class="cprtdb-chip-tag__text">{{ preferredTime || 'Not set' }}</span>
                                                </el-tag>
                                            </div>
                                        </div>

                                        <div class="cprtdb-pref-row">
                                            <div class="cprtdb-pref-row__label"><i class="far fa-clock"></i> Preferred Range</div>
                                            <div class="cprtdb-pref-row__value">
                                                <el-tag effect="plain"  type="info" class="cprtdb-chip-tag">
                                                    <i class="fas fa-arrows-alt-h cprtdb-chip-tag__icon"></i>
                                                    <span class="cprtdb-chip-tag__text">{{ preferredRange || 'Not set' }}</span>
                                                </el-tag>
                                            </div>
                                        </div>

                                        <div class="cprtdb-pref-row">
                                            <div class="cprtdb-pref-row__label"><i class="fas fa-magic"></i> System Optimized</div>
                                            <div class="cprtdb-pref-row__value">
                                                <el-tag effect="light"  :type="systemOptimizedEnabled ? 'success' : 'info'" class="cprtdb-chip-tag">
                                                    <i :class="systemOptimizedEnabled ? 'fas fa-check-circle' : 'fas fa-times-circle'" class="cprtdb-chip-tag__icon"></i>
                                                    <span class="cprtdb-chip-tag__text">{{ systemOptimizedEnabled ? 'Enabled' : 'Disabled' }}</span>
                                                </el-tag>
                                                <template v-if="systemOptimizedEnabled && systemRecommendedTime">
                                                    <el-tag effect="plain"  type="success" class="cprtdb-chip-tag">
                                                        <i class="fas fa-star cprtdb-chip-tag__icon"></i>
                                                        <span class="cprtdb-chip-tag__text">Recommended: {{ systemRecommendedTime }}</span>
                                                    </el-tag>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Pause & Unsubscribe Status -->
                                <div class="cprtdb-pref-section">
                                    <div class="cprtdb-pref-section__head">
                                        <div class="cprtdb-pref-section__icon cprtdb-pref-section__icon--orange">
                                            <i class="fas fa-pause-circle"></i>
                                        </div>
                                        <div class="cprtdb-pref-section__heading">
                                            <h4>Status & Subscription</h4>
                                            <span>Pause & unsubscribe status</span>
                                        </div>
                                    </div>
                                    <div class="cprtdb-pref-section__content">
                                        <div class="cprtdb-pref-row">
                                            <div class="cprtdb-pref-row__label"><i class="fas fa-pause"></i> Paused</div>
                                            <div class="cprtdb-pref-row__value">
                                                <el-tag effect="light"  :type="isPaused ? 'warning' : 'success'" class="cprtdb-chip-tag">
                                                    <i :class="isPaused ? 'fas fa-pause-circle' : 'fas fa-play-circle'" class="cprtdb-chip-tag__icon"></i>
                                                    <span class="cprtdb-chip-tag__text">{{ isPaused ? 'Paused' : 'Active' }}</span>
                                                </el-tag>
                                                <template v-if="isPaused && pauseResumeDate">
                                                    <el-tag effect="plain"  type="warning" class="cprtdb-chip-tag">
                                                        <i class="fas fa-calendar-check cprtdb-chip-tag__icon"></i>
                                                        <span class="cprtdb-chip-tag__text">Resumes: {{ pauseResumeDate }}</span>
                                                    </el-tag>
                                                </template>
                                            </div>
                                        </div>

                                        <div class="cprtdb-pref-row">
                                            <div class="cprtdb-pref-row__label"><i class="fas fa-bell-slash"></i> Unsubscribed</div>
                                            <div class="cprtdb-pref-row__value">
                                                <el-tag effect="light"  :type="isUnsubscribed ? 'danger' : 'success'" class="cprtdb-chip-tag">
                                                    <i :class="isUnsubscribed ? 'fas fa-bell-slash' : 'fas fa-bell'" class="cprtdb-chip-tag__icon"></i>
                                                    <span class="cprtdb-chip-tag__text">{{ isUnsubscribed ? 'Unsubscribed' : 'Subscribed' }}</span>
                                                </el-tag>
                                                <template v-if="isUnsubscribed && unsubscribeAction">
                                                    <el-tag effect="plain"  type="danger" class="cprtdb-chip-tag">
                                                        <i class="fas fa-list cprtdb-chip-tag__icon"></i>
                                                        <span class="cprtdb-chip-tag__text">Action: {{ formatSlug(unsubscribeAction) }}</span>
                                                    </el-tag>
                                                </template>
                                            </div>
                                        </div>

                                        <div class="cprtdb-pref-row" v-if="unsubscribeReason">
                                            <div class="cprtdb-pref-row__label"><i class="fas fa-comment-dots"></i> Reason</div>
                                            <div class="cprtdb-pref-row__value">
                                                <span class="cprtdb-pref-note">{{ unsubscribeReason }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                            </div>

                            <!-- Preference History Timeline -->
                            <div class="cprtdb-pref-section">
                                <div class="cprtdb-pref-section__head">
                                    <div class="cprtdb-pref-section__icon cprtdb-pref-section__icon--pink">
                                        <i class="fas fa-history"></i>
                                    </div>
                                    <div class="cprtdb-pref-section__heading">
                                        <h4>Preference History</h4>
                                        <span>Recent changes timeline</span>
                                    </div>
                                </div>
                                <div class="cprtdb-pref-section__content">
                                    <div v-if="preferenceChanges.length" class="cprtdb-pref-timeline">
                                        <div
                                            v-for="(entry, idx) in preferenceChanges"
                                            :key="idx"
                                            class="cprtdb-pref-timeline__item"
                                            :class="{ 'is-last': idx === preferenceChanges.length - 1 }"
                                        >
                                            <div class="cprtdb-pref-timeline__dot">
                                                <i class="fas fa-circle"></i>
                                            </div>
                                            <div class="cprtdb-pref-timeline__card">
                                                <div class="cprtdb-pref-timeline__row">
                                                    <span class="cprtdb-pref-timeline__action">
                                                        <i class="fas fa-edit"></i> {{ entry.action }}
                                                    </span>
                                                    <span class="cprtdb-pref-timeline__time">
                                                        <i class="far fa-clock"></i> {{ formatDate(entry.time) }}
                                                    </span>
                                                </div>
                                                <div class="cprtdb-pref-timeline__details" v-if="entry.details">
                                                    <template v-if="entry.details.communication_channels && entry.details.communication_channels.length">
                                                        <div class="cprtdb-pref-timeline__detail-group">
                                                            <span class="cprtdb-pref-timeline__detail-label">Channels:</span>
                                                            <div class="cprtdb-pref-timeline__detail-tags">
                                                                <el-tag
                                                                    v-for="(ch, ci) in entry.details.communication_channels"
                                                                    :key="'h-ch-'+idx+'-'+ci"
                                                                    size="small"
                                                                    effect="plain"
                                                                    
                                                                    class="cprtdb-chip-tag"
                                                                >
                                                                    <i :class="channelIcon(ch)" class="cprtdb-chip-tag__icon"></i>
                                                                    <span class="cprtdb-chip-tag__text">{{ formatChannelLabel(ch) }}</span>
                                                                </el-tag>
                                                            </div>
                                                        </div>
                                                    </template>
                                                    <template v-if="entry.details.email_frequency">
                                                        <div class="cprtdb-pref-timeline__detail-group">
                                                            <span class="cprtdb-pref-timeline__detail-label">Frequency:</span>
                                                            <el-tag size="small" effect="plain" type="info" class="cprtdb-chip-tag">
                                                                <i class="fas fa-calendar-week cprtdb-chip-tag__icon"></i>
                                                                <span class="cprtdb-chip-tag__text">{{ entry.details.email_frequency }}</span>
                                                            </el-tag>
                                                        </div>
                                                    </template>
                                                    <template v-if="entry.details.email_time">
                                                        <div class="cprtdb-pref-timeline__detail-group">
                                                            <span class="cprtdb-pref-timeline__detail-label">Email Time:</span>
                                                            <el-tag size="small" effect="plain" type="success" class="cprtdb-chip-tag">
                                                                <i class="fas fa-clock cprtdb-chip-tag__icon"></i>
                                                                <span class="cprtdb-chip-tag__text">{{ entry.details.email_time === 'custom' ? ('Custom · ' + (entry.details.custom_email_time || '--:--')) : entry.details.email_time }}</span>
                                                            </el-tag>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div v-else class="cprtdb-pref-empty cprtdb-pref-empty--timeline">
                                        <i class="far fa-folder-open"></i>
                                        <span>No preference history available</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <el-dialog v-model="editModalVisible" :title="'Edit ' + editModalType" width="500px" >
                        <el-form :model="editFormData" label-width="120px" v-if="editModalType === 'personal'">
                            <el-form-item label="Prefix"><el-input v-model="editFormData.prefix" /></el-form-item>
                            <el-form-item label="First Name"><el-input v-model="editFormData.first_name" /></el-form-item>
                            <el-form-item label="Last Name"><el-input v-model="editFormData.last_name" /></el-form-item>
                            <el-form-item label="Phone"><el-input v-model="editFormData.phone" /></el-form-item>
                            <el-form-item label="DOB"><el-date-picker v-model="editFormData.dob" type="date" style="width:100%"/></el-form-item>
                        </el-form>
                        <el-form :model="editFormData" label-width="120px" v-if="editModalType === 'address'">
                            <el-form-item label="Line 1"><el-input v-model="editFormData.line1" /></el-form-item>
                            <el-form-item label="Line 2"><el-input v-model="editFormData.line2" /></el-form-item>
                            <el-form-item label="City"><el-input v-model="editFormData.city" /></el-form-item>
                            <el-form-item label="State"><el-input v-model="editFormData.state" /></el-form-item>
                            <el-form-item label="Zip"><el-input v-model="editFormData.zip" /></el-form-item>
                            <el-form-item label="Country"><el-input v-model="editFormData.country" /></el-form-item>
                        </el-form>
                        <template #footer>
                            <el-button @click="editModalVisible = false">Cancel</el-button>
                            <el-button type="primary" :loading="savingInfo" @click="saveInfoChanges">Save Changes</el-button>
                        </template>
                    </el-dialog>
                </div>
            `,
            props: {
                subscriber: Object
            },
            setup(props) {
                const editModalVisible = ref(false);
                const editModalType = ref('');
                const editFormData = ref({});
                const savingInfo = ref(false);

                const openEditModal = (type) => {
                    editModalType.value = type;
                    if (type === 'personal') {
                        editFormData.value = JSON.parse(JSON.stringify({
                            prefix: props.subscriber.prefix,
                            first_name: props.subscriber.first_name,
                            last_name: props.subscriber.last_name,
                            phone: props.subscriber.phone,
                            dob: props.subscriber.dob
                        }));
                    } else if (type === 'address') {
                        editFormData.value = JSON.parse(JSON.stringify(props.subscriber.address || {}));
                    }
                    editModalVisible.value = true;
                };

                const saveInfoChanges = async () => {
                    savingInfo.value = true;
                    try {
                        const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                            method: 'POST',
                            body: new URLSearchParams({
                                action: 'ccspmailer_admin_action',
                                admin_action: editModalType.value === 'personal' ? 'update_subscriber_personal_info_subsdetaildrawer' : 'update_subscriber_address_info_subsdetaildrawer',
                                nonce: ccspmailer_admin.nonce,
                                subscriber_id: props.subscriber.id,
                                ...(editModalType.value === 'personal' ? {
                                    prefix: editFormData.value.prefix || '',
                                    first_name: editFormData.value.first_name || '',
                                    last_name: editFormData.value.last_name || '',
                                    phone: editFormData.value.phone || '',
                                    dob: editFormData.value.dob || ''
                                } : {
                                    address_line_1: editFormData.value.line1 || '',
                                    address_line_2: editFormData.value.line2 || '',
                                    city: editFormData.value.city || '',
                                    state: editFormData.value.state || '',
                                    postal_code: editFormData.value.zip || '',
                                    country: editFormData.value.country || ''
                                })
                            })
                        });
                        const data = await response.json();
                        if (data.success) {
                            if (editModalType.value === 'personal') {
                                props.subscriber.prefix = editFormData.value.prefix;
                                props.subscriber.first_name = editFormData.value.first_name;
                                props.subscriber.last_name = editFormData.value.last_name;
                                props.subscriber.phone = editFormData.value.phone;
                                props.subscriber.dob = editFormData.value.dob;
                                props.subscriber.full_name = `${editFormData.value.first_name} ${editFormData.value.last_name}`;
                            } else {
                                props.subscriber.address = {
                                    line1: editFormData.value.line1, line2: editFormData.value.line2,
                                    city: editFormData.value.city, state: editFormData.value.state,
                                    zip: editFormData.value.zip, country: editFormData.value.country
                                };
                            }
                            ElNotification({ title: 'Success', message: 'Information updated successfully', type: 'success', duration: 3000, position: 'bottom-right' });
                            editModalVisible.value = false;
                        } else {
                            ElNotification({ title: 'Error', message: data.data || 'Failed to update information', type: 'error', duration: 3000, position: 'bottom-right' });
                        }
                    } catch (e) {
                        ElNotification({ title: 'Error', message: 'An error occurred while updating', type: 'error', duration: 3000, position: 'bottom-right' });
                    } finally {
                        savingInfo.value = false;
                    }
                };

                /* ===== Computed helpers for subscriber_preferences (Fixed Vue.computed to computed) ===== */
                const prefs = computed(() => props.subscriber?.subscriber_preferences || {});

                const communicationChannels = computed(() => prefs.value?.communication?.channels || []);
                const frequencyLabel = computed(() => prefs.value?.communication?.email_frequency || prefs.value?.communication?.frequency_setting || '');
                const emailTime = computed(() => prefs.value?.communication?.email_time || '');
                const customEmailTime = computed(() => prefs.value?.communication?.custom_email_time || '');

                const contentCategories = computed(() => prefs.value?.content_preferences?.categories || []);
                const contentTopics = computed(() => prefs.value?.content_preferences?.topics || []);
                const productInterests = computed(() => prefs.value?.content_preferences?.product_interests || []);

                const preferredTime = computed(() => prefs.value?.send_time?.subscriber?.preferred_time || '');
                const preferredRange = computed(() => {
                    const range = prefs.value?.send_time?.subscriber?.preferred_time_range;
                    if (range && (range.start || range.end)) {
                        return (range.start || '--:--') + ' - ' + (range.end || '--:--');
                    }
                    return '';
                });
                const systemOptimizedEnabled = computed(() => !!prefs.value?.send_time?.system_optimized?.enabled);
                const systemRecommendedTime = computed(() => prefs.value?.send_time?.system_optimized?.recommended_time || '');

                const isPaused = computed(() => !!prefs.value?.pause?.is_paused);
                const pauseResumeDate = computed(() => prefs.value?.pause?.resume_datetime || '');

                const isUnsubscribed = computed(() => !!prefs.value?.unsubscribe?.is_unsubscribed);
                const unsubscribeAction = computed(() => prefs.value?.unsubscribe?.action || '');
                const unsubscribeReason = computed(() => prefs.value?.unsubscribe?.reason || prefs.value?.unsubscribe?.additional_feedback || '');

                const preferenceChanges = computed(() => prefs.value?.history?.preference_changes || []);

                const emailTimeLabel = computed(() => {
                    const map = { morning: 'Morning 08:00 AM', afternoon: 'Afternoon 01:00 PM', evening: 'Evening 06:00 PM', night: 'Night 10:00 PM', custom: 'Custom' };
                    return map[emailTime.value] || emailTime.value || '';
                });

                const statusLabel = computed(() => {
                    if (isUnsubscribed.value) return 'Unsubscribed';
                    if (isPaused.value) return 'Paused';
                    return 'Active';
                });

                const statusIcon = computed(() => {
                    if (isUnsubscribed.value) return 'fas fa-bell-slash';
                    if (isPaused.value) return 'fas fa-pause-circle';
                    return 'fas fa-check-circle';
                });

                /* ===== Formatters ===== */
                const formatSlug = (slug) => {
                    if (!slug) return '';
                    return String(slug)
                        .replace(/_/g, ' ')
                        .replace(/\b\w/g, c => c.toUpperCase());
                };

                const formatChannelLabel = (ch) => {
                    const map = { email: 'Email', sms: 'SMS', push: 'Push', whatsapp: 'WhatsApp' };
                    return map[ch] || formatSlug(ch);
                };

                const channelIcon = (ch) => {
                    const map = {
                        email: 'fas fa-envelope',
                        sms: 'fas fa-sms',
                        push: 'fas fa-bell',
                        whatsapp: 'fab fa-whatsapp'
                    };
                    return map[ch] || 'fas fa-comment';
                };

                const channelTagType = (ch) => {
                    const map = { email: 'primary', sms: 'success', push: 'warning', whatsapp: 'success' };
                    return map[ch] || 'info';
                };

                const formatDate = (dateStr) => {
                    if (!dateStr) return '';
                    const d = new Date(dateStr.replace(' ', 'T'));
                    if (isNaN(d.getTime())) return dateStr;
                    return d.toLocaleString(undefined, {
                        year: 'numeric', month: 'short', day: 'numeric',
                        hour: '2-digit', minute: '2-digit'
                    });
                };

                return {
                    editModalVisible, editModalType, editFormData, savingInfo,
                    openEditModal, saveInfoChanges,
                    communicationChannels, frequencyLabel, emailTime, customEmailTime, emailTimeLabel,
                    contentCategories, contentTopics, productInterests,
                    preferredTime, preferredRange,
                    systemOptimizedEnabled, systemRecommendedTime,
                    isPaused, pauseResumeDate,
                    isUnsubscribed, unsubscribeAction, unsubscribeReason,
                    preferenceChanges,
                    statusLabel, statusIcon,
                    formatSlug, formatChannelLabel, channelIcon, channelTagType, formatDate
                };
            }
        };

        // --- CRM Tab Component ---
        // --- CRM Tab Component ---
        const CpsdTabCrm = {
            template: `
                <div class="tab_crm_wrapper">
                    <!-- Action Bar -->
                    <div class="tab_crm_action_bar">
                        <h3 class="tab_crm_main_title">CRM Overview</h3>
                        <el-button type="primary" plain size="small" @click="openEditModal">
                            <i class="fas fa-edit"></i> Edit CRM Data
                        </el-button>
                    </div>

                    <!-- Loading Skeleton -->
                    <div v-if="loading" class="tab_crm_skeleton_grid">
                        <el-skeleton :rows="4" animated />
                        <el-skeleton :rows="4" animated />
                        <el-skeleton :rows="4" animated />
                    </div>

                    <!-- Content -->
                    <div v-else-if="crmData" class="tab_crm_content">
                        
                        <!-- 1. Lifecycle Timeline -->
                        <div class="tab_crm_card tab_crm_timeline_card">
                            <div class="tab_crm_timeline">
                                <div 
                                    v-for="(stage, index) in lifecycleStages" 
                                    :key="stage.key"
                                    class="tab_crm_timeline_step"
                                    :class="{
                                        'is-active': crmData.lifecycle_stage === stage.key, 
                                        'is-completed': getStageIndex(crmData.lifecycle_stage) > index,
                                        'is-lost': crmData.lifecycle_stage === 'lost'
                                    }"
                                >
                                    <div class="tab_crm_timeline_icon">
                                        <i :class="stage.icon"></i>
                                    </div>
                                    <div class="tab_crm_timeline_label">{{ stage.label }}</div>
                                    <div class="tab_crm_timeline_connector" v-if="index < lifecycleStages.length - 1"></div>
                                </div>
                            </div>
                        </div>

                        <!-- 2. Hero Metrics Row -->
                        <div class="tab_crm_hero_grid">
                            <!-- Revenue & Probability -->
                            <div class="tab_crm_card tab_crm_hero_card">
                                <div class="tab_crm_hero_header">
                                    <div class="tab_crm_hero_icon bg-success-light"><i class="fas fa-coins text-success"></i></div>
                                    <div>
                                        <span class="tab_crm_hero_label">Potential Revenue</span>
                                        <h2 class="tab_crm_hero_value">{{ formatCurrency(crmData.potential_revenue) }}</h2>
                                    </div>
                                </div>
                                <div class="tab_crm_progress_block">
                                    <div class="tab_crm_progress_label">
                                        <span>Win Probability</span>
                                        <span class="tab_crm_progress_value">{{ crmData.probability || 0 }}%</span>
                                    </div>
                                    <el-progress 
                                        :percentage="crmData.probability || 0" 
                                        :color="crmData.probability > 75 ? '#10b981' : crmData.probability > 40 ? '#f59e0b' : '#ef4444'" 
                                        :stroke-width="8" :show-text="false"
                                    />
                                </div>
                            </div>

                            <!-- Lead Score & Health -->
                            <div class="tab_crm_card tab_crm_hero_card">
                                <div class="tab_crm_hero_header">
                                    <div class="tab_crm_hero_icon bg-primary-light"><i class="fas fa-bullseye text-primary"></i></div>
                                    <div>
                                        <span class="tab_crm_hero_label">Lead Score & Health</span>
                                        <h2 class="tab_crm_hero_value">{{ crmData.lead_score || 0 }} <span class="tab_crm_hero_sub">/ 100</span></h2>
                                    </div>
                                </div>
                                <div class="tab_crm_progress_block">
                                    <div class="tab_crm_progress_label">
                                        <span>Health Score ({{ crmData.health_score || 100 }}%)</span>
                                        <el-tag size="small" :type="riskType(crmData.churn_risk)" effect="dark">
                                            <i class="fas fa-shield-alt" style="margin-right:4px;"></i> {{ formatText(crmData.churn_risk) }} Risk
                                        </el-tag>
                                    </div>
                                    <el-progress 
                                        :percentage="crmData.health_score || 100" 
                                        :color="healthScoreColor(crmData.health_score)" 
                                        :stroke-width="8" :show-text="false"
                                    />
                                </div>
                            </div>

                            <!-- Next Action -->
                            <div class="tab_crm_card tab_crm_hero_card tab_crm_hero_action">
                                <div class="tab_crm_hero_header">
                                    <div class="tab_crm_hero_icon bg-warning-light"><i class="fas fa-bolt text-warning"></i></div>
                                    <div>
                                        <span class="tab_crm_hero_label">Next Action Due</span>
                                        <h2 class="tab_crm_hero_value">{{ formatDate(crmData.next_action_due_at, true) }}</h2>
                                    </div>
                                </div>
                                <div class="tab_crm_highlight_text">
                                    {{ crmData.next_action || 'No action scheduled' }}
                                </div>
                            </div>
                        </div>

                        <!-- 3. Detailed Grid -->
                        <div class="tab_crm_details_grid">
                            <!-- Deal & Lead Info -->
                            <div class="tab_crm_card">
                                <div class="tab_crm_card_header">
                                    <h3><i class="fas fa-handshake text-warning"></i> Deal & Lead Information</h3>
                                </div>
                                <div class="tab_crm_card_body">
                                    <div class="tab_crm_info_row">
                                        <span class="label">Lead Status:</span>
                                        <span class="value"><el-tag size="small" :type="leadStatusType(crmData.lead_status)" effect="dark">{{ formatText(crmData.lead_status) }}</el-tag></span>
                                    </div>
                                    <div class="tab_crm_info_row">
                                        <span class="label">Temperature:</span>
                                        <span class="value">
                                            <el-tag size="small" :type="tempType(crmData.lead_temperature)" effect="light">
                                                <i :class="tempIcon(crmData.lead_temperature)" style="margin-right:4px;"></i> {{ formatText(crmData.lead_temperature) }}
                                            </el-tag>
                                        </span>
                                    </div>
                                    <div class="tab_crm_info_row"><span class="label">Priority:</span><span class="value">{{ formatText(crmData.lead_priority) }}</span></div>
                                    <div class="tab_crm_info_row"><span class="label">Source:</span><span class="value">{{ formatText(crmData.lead_source) }}</span></div>
                                    <div class="tab_crm_info_row"><span class="label">Expected Close:</span><span class="value">{{ formatDate(crmData.expected_close_date) }}</span></div>
                                    <div class="tab_crm_info_row"><span class="label">Custom Status:</span><span class="value">{{ formatText(crmData.custom_status) || '-' }}</span></div>
                                </div>
                            </div>

                            <!-- Role & Comm -->
                            <div class="tab_crm_card">
                                <div class="tab_crm_card_header">
                                    <h3><i class="fas fa-id-badge text-info"></i> Role & Communication</h3>
                                </div>
                                <div class="tab_crm_card_body">
                                    <div class="tab_crm_info_row"><span class="label">Position:</span><span class="value">{{ crmData.company_position || '-' }}</span></div>
                                    <div class="tab_crm_info_row"><span class="label">Department:</span><span class="value">{{ crmData.department || '-' }}</span></div>
                                    <div class="tab_crm_info_row"><span class="label">Decision Role:</span><span class="value">{{ formatText(crmData.decision_role) }}</span></div>
                                    <div class="tab_crm_info_row">
                                        <span class="label">Pref. Channel:</span>
                                        <span class="value">
                                            <i :class="channelIcon(crmData.preferred_contact_channel)" style="margin-right: 5px;"></i>
                                            {{ formatText(crmData.preferred_contact_channel) }}
                                        </span>
                                    </div>
                                    <div class="tab_crm_info_row"><span class="label">Pref. Time:</span><span class="value">{{ crmData.preferred_contact_time || '-' }}</span></div>
                                    <div class="tab_crm_info_row"><span class="label">Comm. Status:</span><span class="value"><el-tag size="small" effect="light" type="info">{{ formatText(crmData.communication_status) }}</el-tag></span></div>
                                </div>
                            </div>

                            <!-- Follow-ups & AI -->
                            <div class="tab_crm_card">
                                <div class="tab_crm_card_header">
                                    <h3><i class="fas fa-tasks text-primary"></i> Follow-ups & AI Insights</h3>
                                </div>
                                <div class="tab_crm_card_body">
                                    <div class="tab_crm_info_row"><span class="label">Next Follow-up:</span><span class="value">{{ formatDate(crmData.next_followup_at, true) }}</span></div>
                                    <div class="tab_crm_info_row"><span class="label">Last Follow-up:</span><span class="value">{{ formatDate(crmData.last_followup_at, true) }}</span></div>
                                    <div class="tab_crm_info_row"><span class="label">AI Sentiment:</span><span class="value">{{ formatText(crmData.ai_sentiment) }}</span></div>
                                    <div class="tab_crm_info_row">
                                        <span class="label">VIP / Blacklist:</span>
                                        <span class="value">
                                            <el-tag size="small" :type="crmData.is_vip ? 'warning' : 'info'" effect="dark" style="margin-right:4px;"><i class="fas fa-crown"></i> VIP</el-tag>
                                            <el-tag size="small" :type="crmData.is_blacklisted ? 'danger' : 'info'" effect="plain"><i class="fas fa-ban"></i> BList</el-tag>
                                        </span>
                                    </div>
                                    <div class="tab_crm_ai_box" v-if="crmData.ai_summary">
                                        <h4><i class="fas fa-robot text-purple"></i> AI Summary</h4>
                                        <p>{{ crmData.ai_summary }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- No Data State -->
                    <div v-else class="tab_crm_empty_state">
                        <i class="fas fa-chart-line"></i>
                        <h3>No CRM Data Available</h3>
                        <p>Start tracking this subscriber's journey by adding CRM details.</p>
                        <el-button type="primary" @click="openEditModal">Add CRM Data</el-button>
                    </div>

                    <!-- Edit CRM Modal -->
                    <el-dialog 
                        v-model="editModalVisible" 
                        title="Edit CRM Information" 
                        width="800px" 
                        top="5vh" 
                        
                        class="tab_crm_modal_dialog"
                        :close-on-click-modal="false"
                    >
                        <div v-loading="loadingEdit" element-loading-text="Fetching current CRM data...">
                            <el-tabs v-model="activeEditTab" tab-position="left" class="tab_crm_edit_tabs">
                                
                                <!-- Tab 1: Lead & Deal -->
                                <el-tab-pane label="Lead & Deal" name="lead">
                                    <el-form :model="editForm" label-position="top" class="tab_crm_edit_form">
                                        <div class="tab_crm_form_grid">
                                            <el-form-item label="Lifecycle Stage">
                                                <el-select v-model="editForm.lifecycle_stage" style="width: 100%;">
                                                    <el-option v-for="stage in lifecycleStages" :key="stage.key" :label="stage.label" :value="stage.key" />
                                                </el-select>
                                            </el-form-item>
                                            <el-form-item label="Lead Status">
                                                <el-select v-model="editForm.lead_status" style="width: 100%;">
                                                    <el-option label="New" value="new" /><el-option label="Contacted" value="contacted" />
                                                    <el-option label="Qualified" value="qualified" /><el-option label="Negotiation" value="negotiation" />
                                                    <el-option label="Won" value="won" /><el-option label="Lost" value="lost" />
                                                </el-select>
                                            </el-form-item>
                                            <el-form-item label="Lead Score (0-100)">
                                                <el-input-number v-model="editForm.lead_score" :min="0" :max="100" style="width: 100%;" />
                                            </el-form-item>
                                            <el-form-item label="Lead Priority">
                                                <el-select v-model="editForm.lead_priority" style="width: 100%;">
                                                    <el-option label="Low" value="low" /><el-option label="Medium" value="medium" />
                                                    <el-option label="High" value="high" />
                                                </el-select>
                                            </el-form-item>
                                            <el-form-item label="Lead Temperature">
                                                <el-select v-model="editForm.lead_temperature" style="width: 100%;">
                                                    <el-option label="Cold" value="cold" /><el-option label="Warm" value="warm" />
                                                    <el-option label="Hot" value="hot" />
                                                </el-select>
                                            </el-form-item>
                                            <el-form-item label="Lead Source">
                                                <el-input v-model="editForm.lead_source" placeholder="e.g., Website, Referral" />
                                            </el-form-item>
                                            <el-form-item label="Potential Revenue ($)">
                                                <el-input-number v-model="editForm.potential_revenue" :min="0" :precision="2" style="width: 100%;" />
                                            </el-form-item>
                                            <el-form-item label="Win Probability (0-100%)">
                                                <el-input-number v-model="editForm.probability" :min="0" :max="100" style="width: 100%;" />
                                            </el-form-item>
                                            <el-form-item label="Expected Close Date">
                                                <el-date-picker v-model="editForm.expected_close_date" type="date" style="width: 100%;" />
                                            </el-form-item>
                                            <el-form-item label="Custom Status">
                                                <el-input v-model="editForm.custom_status" placeholder="Any custom status" />
                                            </el-form-item>
                                        </div>
                                    </el-form>
                                </el-tab-pane>

                                <!-- Tab 2: Actions & Comm -->
                                <el-tab-pane label="Actions & Comm" name="actions">
                                    <el-form :model="editForm" label-position="top" class="tab_crm_edit_form">
                                        <div class="tab_crm_form_grid">
                                            <el-form-item label="Next Action">
                                                <el-input v-model="editForm.next_action" placeholder="e.g., Send proposal" />
                                            </el-form-item>
                                            <el-form-item label="Next Action Due">
                                                <el-date-picker v-model="editForm.next_action_due_at" type="datetime" style="width: 100%;" />
                                            </el-form-item>
                                            <el-form-item label="Next Follow-up">
                                                <el-date-picker v-model="editForm.next_followup_at" type="datetime" style="width: 100%;" />
                                            </el-form-item>
                                            <el-form-item label="Company Position">
                                                <el-input v-model="editForm.company_position" placeholder="e.g., Marketing Director" />
                                            </el-form-item>
                                            <el-form-item label="Department">
                                                <el-input v-model="editForm.department" placeholder="e.g., Marketing" />
                                            </el-form-item>
                                            <el-form-item label="Decision Role">
                                                <el-select v-model="editForm.decision_role" style="width: 100%;">
                                                    <el-option label="Unknown" value="unknown" /><el-option label="Influencer" value="influencer" />
                                                    <el-option label="Decision Maker" value="decision_maker" /><el-option label="Blocker" value="blocker" />
                                                </el-select>
                                            </el-form-item>
                                            <el-form-item label="Preferred Channel">
                                                <el-select v-model="editForm.preferred_contact_channel" style="width: 100%;">
                                                    <el-option label="Email" value="email" /><el-option label="Phone" value="phone" />
                                                    <el-option label="SMS" value="sms" />
                                                </el-select>
                                            </el-form-item>
                                            <el-form-item label="Preferred Time">
                                                <el-input v-model="editForm.preferred_contact_time" placeholder="e.g., Mornings" />
                                            </el-form-item>
                                        </div>
                                    </el-form>
                                </el-tab-pane>

                                <!-- Tab 3: Health & AI -->
                                <el-tab-pane label="Health & AI" name="health">
                                    <el-form :model="editForm" label-position="top" class="tab_crm_edit_form">
                                        <div class="tab_crm_form_grid">
                                            <el-form-item label="Health Score (0-100)">
                                                <el-input-number v-model="editForm.health_score" :min="0" :max="100" style="width: 100%;" />
                                            </el-form-item>
                                            <el-form-item label="Satisfaction Score (1-5)">
                                                <el-input-number v-model="editForm.satisfaction_score" :min="1" :max="5" style="width: 100%;" />
                                            </el-form-item>
                                            <el-form-item label="Churn Risk">
                                                <el-select v-model="editForm.churn_risk" style="width: 100%;">
                                                    <el-option label="Low" value="low" /><el-option label="Medium" value="medium" />
                                                    <el-option label="High" value="high" />
                                                </el-select>
                                            </el-form-item>
                                            <el-form-item label="Communication Status">
                                                <el-select v-model="editForm.communication_status" style="width: 100%;">
                                                    <el-option label="Active" value="active" /><el-option label="Paused" value="paused" />
                                                    <el-option label="Opted Out" value="opted_out" />
                                                </el-select>
                                            </el-form-item>
                                            <el-form-item label="AI Sentiment">
                                                <el-select v-model="editForm.ai_sentiment" style="width: 100%;">
                                                    <el-option label="Positive" value="positive" /><el-option label="Neutral" value="neutral" />
                                                    <el-option label="Negative" value="negative" /><el-option label="Unknown" value="unknown" />
                                                </el-select>
                                            </el-form-item>
                                            <el-form-item label="AI Next Best Action">
                                                <el-input v-model="editForm.ai_next_best_action" placeholder="AI suggested action" />
                                            </el-form-item>
                                            <el-form-item label="VIP Status">
                                                <el-switch v-model="editForm.is_vip" active-text="Yes VIP" inactive-text="No" />
                                            </el-form-item>
                                            <el-form-item label="Blacklisted">
                                                <el-switch v-model="editForm.is_blacklisted" active-text="Yes" inactive-text="No" />
                                            </el-form-item>
                                            <el-form-item label="AI Summary" class="tab_crm_form_full">
                                                <el-input v-model="editForm.ai_summary" type="textarea" :rows="3" placeholder="Brief AI summary..." />
                                            </el-form-item>
                                        </div>
                                    </el-form>
                                </el-tab-pane>
                            </el-tabs>
                        </div>

                        <template #footer>
                            <el-button @click="editModalVisible = false">Cancel</el-button>
                            <el-button type="primary" :loading="savingEdit" @click="saveCrmData">
                                <i class="fas fa-save"></i> Save Changes
                            </el-button>
                        </template>
                    </el-dialog>
                </div>
            `,
            props: {
                subscriberId: Number,
                useRealData: {
                    type: Boolean,
                    default: true
                }
            },
            setup(props) {
                const loading = ref(false);
                const crmData = ref(null);
                const editModalVisible = ref(false);
                const loadingEdit = ref(false);
                const savingEdit = ref(false);
                const activeEditTab = ref('lead');

                const dummyData = {
                    lifecycle_stage: 'negotiation', lead_status: 'qualified', lead_score: 85, lead_priority: 'high',
                    lead_temperature: 'hot', lead_source: 'Website', potential_revenue: 25000, probability: 75,
                    expected_close_date: '2024-08-15', company_position: 'Marketing Director', department: 'Marketing',
                    decision_role: 'decision_maker', preferred_contact_channel: 'email', preferred_contact_time: 'Mornings',
                    communication_status: 'active', next_followup_at: '2024-07-20 10:00:00', last_followup_at: '2024-07-10 14:00:00',
                    next_action: 'Send revised proposal and pricing breakdown', next_action_due_at: '2024-07-18 16:00:00', 
                    health_score: 90, satisfaction_score: 4, churn_risk: 'low', is_vip: true, is_blacklisted: false, 
                    ai_sentiment: 'positive', ai_next_best_action: 'Offer 10% discount to close deal', 
                    ai_summary: 'Highly engaged prospect. Opens all emails and attends meetings regularly. Ready to negotiate final terms.',
                    custom_status: 'Pending Legal Review'
                };

                const lifecycleStages = [
                    { key: 'lead', label: 'Lead', icon: 'fas fa-user-plus' },
                    { key: 'contacted', label: 'Contacted', icon: 'fas fa-phone' },
                    { key: 'qualified', label: 'Qualified', icon: 'fas fa-check-circle' },
                    { key: 'negotiation', label: 'Negotiation', icon: 'fas fa-handshake' },
                    { key: 'won', label: 'Won', icon: 'fas fa-trophy' },
                    { key: 'lost', label: 'Lost', icon: 'fas fa-times-circle' }
                ];

                const editForm = ref({});

                const loadCrmData = async () => {
                    loading.value = true;
                    try {
                        if (props.useRealData) {
                            const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                                method: 'POST',
                                body: new URLSearchParams({
                                    action: 'ccspmailer_admin_action',
                                    admin_action: 'get_subscriber_crm_data',
                                    nonce: ccspmailer_admin.nonce,
                                    subscriber_id: props.subscriberId
                                })
                            });
                            const data = await response.json();
                            if (data.success && data.data) {
                                crmData.value = data.data;
                            } else {
                                crmData.value = null; // No data found
                            }
                        } else {
                            // Use Dummy Data
                            await new Promise(r => setTimeout(r, 800));
                            crmData.value = dummyData;
                        }
                    } catch (e) {
                        console.error('Error loading CRM data:', e);
                        ElNotification({ title: 'Error', message: 'Failed to load CRM data.', type: 'error', duration: 3000, position: 'bottom-right' });
                        crmData.value = null;
                    } finally {
                        loading.value = false;
                    }
                };

                const openEditModal = async () => {
                    activeEditTab.value = 'lead';
                    editModalVisible.value = true;
                    loadingEdit.value = true;

                    try {
                        // Fetch fresh data for editing to ensure minimal edits
                        let currentData = crmData.value || {};
                        if (props.useRealData) {
                            const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                                method: 'POST',
                                body: new URLSearchParams({
                                    action: 'ccspmailer_admin_action',
                                    admin_action: 'get_subscriber_crm_data',
                                    nonce: ccspmailer_admin.nonce,
                                    subscriber_id: props.subscriberId
                                })
                            });
                            const data = await response.json();
                            if (data.success) currentData = data.data || {};
                        } else {
                            currentData = dummyData;
                        }

                        // Populate form
                        editForm.value = JSON.parse(JSON.stringify(currentData));
                        
                        // Fallbacks for empty data
                        if(!editForm.value.lifecycle_stage) editForm.value.lifecycle_stage = 'lead';
                        if(!editForm.value.lead_status) editForm.value.lead_status = 'new';
                        if(!editForm.value.lead_score) editForm.value.lead_score = 0;
                        if(!editForm.value.probability) editForm.value.probability = 0;
                        if(!editForm.value.potential_revenue) editForm.value.potential_revenue = 0;
                        if(!editForm.value.health_score) editForm.value.health_score = 100;

                    } catch (e) {
                        ElNotification({ title: 'Error', message: 'Failed to fetch data for editing.', type: 'error', duration: 3000, position: 'bottom-right' });
                        editModalVisible.value = false;
                    } finally {
                        loadingEdit.value = false;
                    }
                };

                const saveCrmData = async () => {
                    savingEdit.value = true;
                    try {
                        if (props.useRealData) {
                            const body = new URLSearchParams({
                                action: 'ccspmailer_admin_action',
                                admin_action: 'save_subscriber_crm_data',
                                nonce: ccspmailer_admin.nonce,
                                subscriber_id: props.subscriberId,
                                crm_data: JSON.stringify(editForm.value)
                            });

                            const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', { method: 'POST', body });
                            const data = await response.json();
                            
                            if (!data.success) {
                                throw new Error(data.data || 'Failed to save CRM data');
                            }
                        } else {
                            await new Promise(r => setTimeout(r, 800));
                        }

                        // Update local state
                        crmData.value = JSON.parse(JSON.stringify(editForm.value));
                        ElNotification({ title: 'Success', message: 'CRM data updated successfully!', type: 'success', duration: 3000, position: 'bottom-right' });
                        editModalVisible.value = false;
                    } catch (e) {
                        console.error('Error saving CRM data:', e);
                        ElNotification({ title: 'Error', message: e.message || 'Failed to save CRM data.', type: 'error', duration: 4000, position: 'bottom-right' });
                    } finally {
                        savingEdit.value = false;
                    }
                };

                // Helpers
                const getStageIndex = (key) => lifecycleStages.findIndex(s => s.key === key);
                
                const formatText = (text) => text ? text.charAt(0).toUpperCase() + text.slice(1) : '-';
                const formatCurrency = (val) => '$' + parseFloat(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                const formatDate = (value, includeTime = false) => {
                    if (!value) return '-';
                    const d = new Date(value);
                    if (isNaN(d.getTime())) return value;
                    const opts = { year: 'numeric', month: 'short', day: 'numeric' };
                    if (includeTime) { opts.hour = '2-digit'; opts.minute = '2-digit'; }
                    return d.toLocaleDateString('en-US', opts);
                };

                const leadStatusType = (status) => ({ new: 'info', contacted: 'primary', qualified: 'warning', negotiation: 'success', won: 'success', lost: 'danger' }[status] || 'info');
                const riskType = (risk) => ({ low: 'success', medium: 'warning', high: 'danger' }[risk] || 'info');
                const tempType = (temp) => ({ cold: 'info', warm: 'warning', hot: 'danger' }[temp] || 'info');
                const tempIcon = (temp) => ({ cold: 'fas fa-snowflake', warm: 'fas fa-fire', hot: 'fas fa-fire-flame-curved' }[temp] || 'fas fa-thermometer-half');
                const leadScoreColor = (score) => (score >= 70 ? '#10b981' : score >= 40 ? '#f59e0b' : '#ef4444');
                const healthScoreColor = (score) => (score >= 80 ? '#10b981' : score >= 50 ? '#f59e0b' : '#ef4444');
                const channelIcon = (channel) => ({ email: 'fas fa-envelope', phone: 'fas fa-phone', sms: 'fas fa-sms' }[channel] || 'fas fa-comments');

                onMounted(() => { loadCrmData(); });

                return {
                    loading, crmData, editModalVisible, loadingEdit, savingEdit, activeEditTab, editForm,
                    lifecycleStages, getStageIndex, openEditModal, saveCrmData,
                    formatText, formatCurrency, formatDate, leadStatusType, riskType, tempType, tempIcon,
                    leadScoreColor, healthScoreColor, channelIcon
                };
            }
        };

        // --- Companies Tab Component ---
        
        // --- Companies Tab Component ---
        // --- Companies Tab Component ---
        const CpsdTabCompanies = {
            template: `
                <div class="tab_companies_wrapper">
                    <!-- Loading Skeleton -->
                    <div v-if="loading" class="tab_companies_skeleton_grid">
                        <el-skeleton :rows="10" animated v-for="i in 2" :key="i" />
                    </div>

                    <!-- Error State -->
                    <div v-else-if="error" class="tab_companies_error_state">
                        <i class="fas fa-exclamation-triangle"></i>
                        <p>{{ error }}</p>
                        <el-button type="primary" size="small" @click="loadCompanies">Retry</el-button>
                    </div>

                    <!-- Content -->
                    <div v-else-if="companies.length > 0" class="tab_companies_grid">
                        <div v-for="comp in companies" :key="comp.id" class="tab_companies_card">
                            
                            <!-- Card Header -->
                            <div class="tab_companies_header">
                                <div class="tab_companies_media">
                                    <!-- Logo (Rectangular/Large) -->
                                    <el-popover placement="bottom" :width="320" trigger="click" @show="initMediaEdit(comp, 'logo')">
                                        <template #reference>
                                            <div class="tab_companies_media_box tab_companies_logo_box">
                                                <img v-if="comp.logo_url" :src="comp.logo_url" :alt="comp.company_name + ' Logo'" />
                                                <span v-else class="tab_companies_placeholder_text">Logo</span>
                                                <div class="tab_companies_media_overlay">
                                                    <i class="fas fa-pen"></i>
                                                </div>
                                            </div>
                                        </template>
                                        <div class="tab_companies_popover_form">
                                            <h4>Update Company Logo</h4>
                                            <p class="tab_companies_popover_hint">Recommended: 200x50px (PNG/SVG).</p>
                                            <el-input v-model="tempMediaUrl" placeholder="Enter Image URL" size="small" clearable style="margin-bottom: 10px;">
                                                <template #prepend>URL</template>
                                            </el-input>
                                            <div class="tab_companies_popover_actions">
                                                <el-button size="small" @click="tempMediaUrl = ''">Cancel</el-button>
                                                <el-button type="primary" size="small" :loading="savingMedia" @click="saveCompanyMedia(comp, 'logo_url')">Save</el-button>
                                            </div>
                                        </div>
                                    </el-popover>

                                    <!-- Icon (Square) -->
                                    <el-popover placement="bottom" :width="320" trigger="click" @show="initMediaEdit(comp, 'icon')">
                                        <template #reference>
                                            <div class="tab_companies_media_box tab_companies_icon_box">
                                                <img v-if="comp.icon_url" :src="comp.icon_url" :alt="comp.company_name + ' Icon'" />
                                                <span v-else class="tab_companies_placeholder_icon">{{ getInitials(comp.company_name) }}</span>
                                                <div class="tab_companies_media_overlay">
                                                    <i class="fas fa-pen"></i>
                                                </div>
                                            </div>
                                        </template>
                                        <div class="tab_companies_popover_form">
                                            <h4>Update Company Icon</h4>
                                            <p class="tab_companies_popover_hint">Recommended: 100x100px (Square PNG).</p>
                                            <el-input v-model="tempMediaUrl" placeholder="Enter Image URL" size="small" clearable style="margin-bottom: 10px;">
                                                <template #prepend>URL</template>
                                            </el-input>
                                            <div class="tab_companies_popover_actions">
                                                <el-button size="small" @click="tempMediaUrl = ''">Cancel</el-button>
                                                <el-button type="primary" size="small" :loading="savingMedia" @click="saveCompanyMedia(comp, 'icon_url')">Save</el-button>
                                            </div>
                                        </div>
                                    </el-popover>
                                </div>

                                <div class="tab_companies_main_info">
                                    <h3>{{ comp.company_name }}</h3>
                                    <span v-if="comp.legal_name && comp.legal_name !== comp.company_name">{{ comp.legal_name }}</span>
                                    <div class="tab_companies_tags_row">
                                        <el-tag :type="companyStatusType(comp.company_status)" size="small" type="success" effect="light">
                                            <i class="fas fa-circle" style="font-size: 6px; margin-right: 4px; vertical-align: middle;"></i>
                                            {{ formatText(comp.company_status) }}
                                        </el-tag>
                                        <el-tag v-if="comp.lifecycle_stage" size="small"  type="success" effect="light">
                                            {{ formatText(comp.lifecycle_stage) }}
                                        </el-tag>
                                    </div>
                                </div>

                                <el-button type="primary" plain size="small" @click="openEditModal(comp)" class="tab_companies_edit_btn">
                                    <i class="fas fa-edit"></i> Edit
                                </el-button>
                            </div>

                            <!-- Card Body -->
                            <div class="tab_companies_body">
                                <!-- Quick Stats Row -->
                                <div class="tab_companies_quick_stats">
                                    <div class="tab_companies_stat_item" v-if="comp.annual_revenue">
                                        <i class="fas fa-coins text-success"></i>
                                        <div>
                                            <span class="tab_companies_stat_label">Revenue</span>
                                            <span class="tab_companies_stat_value">{{ formatCurrency(comp.annual_revenue) }}</span>
                                        </div>
                                    </div>
                                    <div class="tab_companies_stat_item" v-if="comp.employee_count">
                                        <i class="fas fa-users text-primary"></i>
                                        <div>
                                            <span class="tab_companies_stat_label">Employees</span>
                                            <span class="tab_companies_stat_value">{{ comp.employee_count }}</span>
                                        </div>
                                    </div>
                                    <div class="tab_companies_stat_item" v-if="comp.founded_year">
                                        <i class="fas fa-calendar-alt text-warning"></i>
                                        <div>
                                            <span class="tab_companies_stat_label">Founded</span>
                                            <span class="tab_companies_stat_value">{{ comp.founded_year }}</span>
                                        </div>
                                    </div>
                                </div>

                                <el-divider style="margin: 16px 0;" />

                                <!-- Detailed Info Grid -->
                                <div class="tab_companies_info_grid">
                                    <div class="tab_companies_info_col">
                                        <div class="tab_companies_info_row">
                                            <span class="label"><i class="fas fa-globe"></i> Website</span>
                                            <span class="value"><a :href="comp.website" target="_blank" v-if="comp.website">{{ comp.website }}</a><span v-else>-</span></span>
                                        </div>
                                        <div class="tab_companies_info_row">
                                            <span class="label"><i class="fas fa-envelope"></i> Email</span>
                                            <span class="value">{{ comp.email || '-' }}</span>
                                        </div>
                                        <div class="tab_companies_info_row">
                                            <span class="label"><i class="fas fa-phone"></i> Phone</span>
                                            <span class="value">{{ comp.phone || '-' }}</span>
                                        </div>
                                        <div class="tab_companies_info_row">
                                            <span class="label"><i class="fas fa-industry"></i> Industry</span>
                                            <span class="value">{{ comp.industry || '-' }}</span>
                                        </div>
                                        <div class="tab_companies_info_row">
                                            <span class="label"><i class="fas fa-building"></i> Type</span>
                                            <span class="value">{{ formatText(comp.business_type) || '-' }}</span>
                                        </div>
                                    </div>
                                    <div class="tab_companies_info_col">
                                        <div class="tab_companies_info_row">
                                            <span class="label"><i class="fas fa-map-marker-alt"></i> Location</span>
                                            <span class="value">{{ [comp.city, comp.state, comp.country].filter(Boolean).join(', ') || '-' }}</span>
                                        </div>
                                        <div class="tab_companies_info_row">
                                            <span class="label"><i class="fas fa-id-card"></i> Tax ID</span>
                                            <span class="value">{{ comp.tax_id || '-' }}</span>
                                        </div>
                                        <div class="tab_companies_info_row">
                                            <span class="label"><i class="fas fa-file-alt"></i> Reg. No.</span>
                                            <span class="value">{{ comp.registration_number || '-' }}</span>
                                        </div>
                                        <div class="tab_companies_info_row">
                                            <span class="label"><i class="fas fa-hashtag"></i> Int. Ref</span>
                                            <span class="value">{{ comp.internal_reference || '-' }}</span>
                                        </div>
                                        <div class="tab_companies_info_row">
                                            <span class="label"><i class="fas fa-chart-line"></i> Health</span>
                                            <span class="value">{{ comp.health_score || '-' }} / 100</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Description -->
                                <div class="tab_companies_description" v-if="comp.description">
                                    <p>{{ comp.description }}</p>
                                </div>

                                <!-- AI Summary -->
                                <div class="tab_companies_ai_box" v-if="comp.ai_summary">
                                    <h4><i class="fas fa-robot"></i> AI Summary</h4>
                                    <p>{{ comp.ai_summary }}</p>
                                </div>

                                <!-- Related Subscribers -->
                                <div class="tab_companies_related_subs" v-if="comp.related_subscribers && comp.related_subscribers.length > 0">
                                    <h4><i class="fas fa-users"></i> Other Contacts ({{ comp.related_subscribers.length }})</h4>
                                    <div class="tab_companies_subs_list">
                                        <el-popover 
                                            v-for="sub in comp.related_subscribers" 
                                            :key="sub.id" 
                                            placement="top" 
                                            :width="250" 
                                            trigger="hover"
                                        >
                                            <template #reference>
                                                <div class="tab_companies_sub_avatar">
                                                    <img v-if="useSubsGravatar" :src="getGravatarUrl(sub.email)" :alt="sub.name" />
                                                    <span v-else>{{ getInitials(sub.name) }}</span>
                                                </div>
                                            </template>
                                            <div class="tab_companies_sub_popover">
                                                <strong>{{ sub.name }}</strong>
                                                <span class="tab_companies_sub_email">{{ sub.email }}</span>
                                                <el-button type="primary" plain size="small" @click="copyContactEmail(sub.email)" style="width: 100%; margin-top: 8px;">
                                                    <i class="fas fa-copy"></i> Copy Email
                                                </el-button>
                                            </div>
                                        </el-popover>
                                    </div>
                                </div>
                            </div>

                            <!-- Card Footer -->
                            <div class="tab_companies_footer">
                                <el-tag size="small" effect="plain" type="success" v-if="comp.is_customer"><i class="fas fa-check-circle"></i> Customer</el-tag>
                                <el-tag size="small" effect="plain" type="info" v-if="comp.is_partner"><i class="fas fa-handshake"></i> Partner</el-tag>
                                <el-tag size="small" effect="plain" type="warning" v-if="comp.is_vendor"><i class="fas fa-truck"></i> Vendor</el-tag>
                                <el-tag size="small" effect="plain" type="danger" v-if="comp.is_blacklisted"><i class="fas fa-ban"></i> Blacklisted</el-tag>
                            </div>
                        </div>
                    </div>

                    <!-- Empty State -->
                    <div v-else class="tab_companies_empty">
                        <i class="fas fa-building"></i>
                        <h3>No Companies Associated</h3>
                        <p>This subscriber is not linked to any company records yet.</p>
                    </div>

                    <!-- Edit Company Modal -->
                    <el-dialog 
                        v-model="editModalVisible" 
                        title="Edit Company Information" 
                        width="800px" 
                        top="5vh" 
                       
                        class="tab_companies_modal_dialog"
                        :close-on-click-modal="false"
                    >
                        <div v-loading="loadingEdit" element-loading-text="Fetching company data...">
                            <el-tabs v-model="activeEditTab" tab-position="left" class="tab_companies_edit_tabs" v-if="editForm.id">
                                
                                <!-- Tab 1: Basic Info -->
                                <el-tab-pane label="Basic Info" name="basic">
                                    <el-form :model="editForm" label-position="top" class="tab_companies_edit_form">
                                        <div class="tab_companies_form_grid">
                                            <el-form-item label="Company Name"><el-input v-model="editForm.company_name" /></el-form-item>
                                            <el-form-item label="Legal Name"><el-input v-model="editForm.legal_name" /></el-form-item>
                                            <el-form-item label="Industry"><el-input v-model="editForm.industry" /></el-form-item>
                                            <el-form-item label="Business Type">
                                                <el-select v-model="editForm.business_type" style="width: 100%;">
                                                    <el-option label="Private" value="Private" /><el-option label="Public" value="Public" />
                                                    <el-option label="NGO" value="NGO" /><el-option label="Startup" value="Startup" />
                                                    <el-option label="Government" value="Government" />
                                                </el-select>
                                            </el-form-item>
                                            <el-form-item label="Company Size">
                                                <el-select v-model="editForm.company_size" style="width: 100%;">
                                                    <el-option label="1-10" value="1-10" /><el-option label="11-50" value="11-50" />
                                                    <el-option label="51-200" value="51-200" /><el-option label="Enterprise" value="Enterprise" />
                                                </el-select>
                                            </el-form-item>
                                            <el-form-item label="Employee Count"><el-input-number v-model="editForm.employee_count" :min="0" style="width: 100%;" /></el-form-item>
                                            <el-form-item label="Founded Year"><el-input-number v-model="editForm.founded_year" :min="1600" :max="2100" style="width: 100%;" /></el-form-item>
                                            <el-form-item label="Website"><el-input v-model="editForm.website" /></el-form-item>
                                            <el-form-item label="Email"><el-input v-model="editForm.email" /></el-form-item>
                                            <el-form-item label="Phone"><el-input v-model="editForm.phone" /></el-form-item>
                                            <el-form-item label="Description" class="tab_companies_form_full">
                                                <el-input v-model="editForm.description" type="textarea" :rows="3" />
                                            </el-form-item>
                                        </div>
                                    </el-form>
                                </el-tab-pane>

                                <!-- Tab 2: Status & CRM -->
                                <el-tab-pane label="Status & CRM" name="crm">
                                    <el-form :model="editForm" label-position="top" class="tab_companies_edit_form">
                                        <div class="tab_companies_form_grid">
                                            <el-form-item label="Company Status">
                                                <el-select v-model="editForm.company_status" style="width: 100%;">
                                                    <el-option label="Active" value="active" /><el-option label="Inactive" value="inactive" />
                                                    <el-option label="Prospect" value="prospect" /><el-option label="Lead" value="lead" />
                                                </el-select>
                                            </el-form-item>
                                            <el-form-item label="Lifecycle Stage">
                                                <el-select v-model="editForm.lifecycle_stage" style="width: 100%;">
                                                    <el-option label="Prospect" value="prospect" /><el-option label="Lead" value="lead" />
                                                    <el-option label="Customer" value="customer" /><el-option label="Churned" value="churned" />
                                                </el-select>
                                            </el-form-item>
                                            <el-form-item label="Lead Source"><el-input v-model="editForm.lead_source" /></el-form-item>
                                            <el-form-item label="Internal Reference"><el-input v-model="editForm.internal_reference" /></el-form-item>
                                            <el-form-item label="Lead Score (0-100)"><el-input-number v-model="editForm.lead_score" :min="0" :max="100" style="width: 100%;" /></el-form-item>
                                            <el-form-item label="Health Score (0-100)"><el-input-number v-model="editForm.health_score" :min="0" :max="100" style="width: 100%;" /></el-form-item>
                                            <el-form-item label="Account Manager ID"><el-input-number v-model="editForm.account_manager_user_id" :min="0" style="width: 100%;" /></el-form-item>
                                            <el-form-item label="Owner User ID"><el-input-number v-model="editForm.owner_user_id" :min="0" style="width: 100%;" /></el-form-item>
                                            <el-form-item label="Parent Company ID"><el-input-number v-model="editForm.parent_company_id" :min="0" style="width: 100%;" /></el-form-item>
                                            <div class="tab_companies_form_full tab_companies_switches">
                                                <el-form-item label="Is Customer"><el-switch v-model="editForm.is_customer" :active-value="1" :inactive-value="0" /></el-form-item>
                                                <el-form-item label="Is Partner"><el-switch v-model="editForm.is_partner" :active-value="1" :inactive-value="0" /></el-form-item>
                                                <el-form-item label="Is Vendor"><el-switch v-model="editForm.is_vendor" :active-value="1" :inactive-value="0" /></el-form-item>
                                                <el-form-item label="Is Blacklisted"><el-switch v-model="editForm.is_blacklisted" :active-value="1" :inactive-value="0" /></el-form-item>
                                            </div>
                                        </div>
                                    </el-form>
                                </el-tab-pane>

                                <!-- Tab 3: Financials & Tax -->
                                <el-tab-pane label="Financials" name="fin">
                                    <el-form :model="editForm" label-position="top" class="tab_companies_edit_form">
                                        <div class="tab_companies_form_grid">
                                            <el-form-item label="Annual Revenue ($)"><el-input-number v-model="editForm.annual_revenue" :min="0" :precision="2" style="width: 100%;" /></el-form-item>
                                            <el-form-item label="Preferred Currency"><el-input v-model="editForm.preferred_currency" placeholder="e.g. USD" /></el-form-item>
                                            <el-form-item label="Tax ID"><el-input v-model="editForm.tax_id" /></el-form-item>
                                            <el-form-item label="Registration Number"><el-input v-model="editForm.registration_number" /></el-form-item>
                                        </div>
                                    </el-form>
                                </el-tab-pane>

                                <!-- Tab 4: Address -->
                                <el-tab-pane label="Address" name="addr">
                                    <el-form :model="editForm" label-position="top" class="tab_companies_edit_form">
                                        <div class="tab_companies_form_grid">
                                            <el-form-item label="Street Address 1" class="tab_companies_form_full"><el-input v-model="editForm.street_address_1" /></el-form-item>
                                            <el-form-item label="Street Address 2" class="tab_companies_form_full"><el-input v-model="editForm.street_address_2" /></el-form-item>
                                            <el-form-item label="City"><el-input v-model="editForm.city" /></el-form-item>
                                            <el-form-item label="State / Province"><el-input v-model="editForm.state" /></el-form-item>
                                            <el-form-item label="Postal Code"><el-input v-model="editForm.postal_code" /></el-form-item>
                                            <el-form-item label="Country"><el-input v-model="editForm.country" /></el-form-item>
                                            <el-form-item label="Country Code"><el-input v-model="editForm.country_code" /></el-form-item>
                                            <el-form-item label="Timezone"><el-input v-model="editForm.timezone" /></el-form-item>
                                        </div>
                                    </el-form>
                                </el-tab-pane>

                                <!-- Tab 5: AI & Social -->
                                <el-tab-pane label="AI & Socials" name="ai">
                                    <el-form :model="editForm" label-position="top" class="tab_companies_edit_form">
                                        <div class="tab_companies_form_grid">
                                            <el-form-item label="AI Summary" class="tab_companies_form_full">
                                                <el-input v-model="editForm.ai_summary" type="textarea" :rows="3" />
                                            </el-form-item>
                                            <el-form-item label="AI Sentiment">
                                                <el-select v-model="editForm.ai_sentiment" style="width: 100%;">
                                                    <el-option label="Positive" value="positive" /><el-option label="Neutral" value="neutral" />
                                                    <el-option label="Negative" value="negative" />
                                                </el-select>
                                            </el-form-item>
                                            <el-form-item label="Social Profiles (JSON)" class="tab_companies_form_full">
                                                <el-input v-model="editForm.social_profiles" type="textarea" :rows="4" placeholder='{"linkedin":"url", "twitter":"url"}' />
                                            </el-form-item>
                                        </div>
                                    </el-form>
                                </el-tab-pane>
                            </el-tabs>
                        </div>

                        <template #footer>
                            <el-button @click="editModalVisible = false">Cancel</el-button>
                            <el-button type="primary" :loading="savingEdit" @click="saveCompanyData">
                                <i class="fas fa-save"></i> Save Changes
                            </el-button>
                        </template>
                    </el-dialog>
                </div>
            `,
            props: {
                subscriberId: Number,
                useRealData: {
                    type: Boolean,
                    default: true
                },
                useSubsGravatar: {
                    type: Boolean,
                    default: false
                }
            },
            setup(props) {
                const loading = ref(false);
                const error = ref('');
                const companies = ref([]);
                
                // Media Popover State
                const tempMediaUrl = ref('');
                const savingMedia = ref(false);

                // Edit Modal State
                const editModalVisible = ref(false);
                const loadingEdit = ref(false);
                const savingEdit = ref(false);
                const activeEditTab = ref('basic');
                const editForm = ref({});

                const dummyData = [
                    {
                        id: 1, company_name: 'Acme Corporation', legal_name: 'Acme Corp Ltd.', logo_url: 'https://logo.clearbit.com/acme.com', icon_url: 'https://logo.clearbit.com/acme.com', website: 'https://acme.com', email: 'info@acme.com', phone: '+1 555-0100',
                        industry: 'Technology', business_type: 'Public', company_size: 'Enterprise', employee_count: 1250, annual_revenue: 4500000, founded_year: 1998, 
                        description: 'A leading technology company specializing in enterprise software solutions and cloud infrastructure.',
                        ai_summary: 'Healthy account with recent growth. High engagement across all departments.',
                        city: 'San Francisco', state: 'CA', country: 'USA', company_status: 'active', lifecycle_stage: 'customer', 
                        is_customer: true, is_partner: false, is_vendor: false, is_blacklisted: false, tax_id: 'TAX-12345', registration_number: 'REG-9876', internal_reference: 'REF-001', health_score: 90, lead_score: 80,
                        related_subscribers: [
                            { id: 2, name: 'Jane Doe', email: 'jane@acme.com' },
                            { id: 3, name: 'Bob Smith', email: 'bob@acme.com' },
                            { id: 4, name: 'Alice Lee', email: 'alice@acme.com' }
                        ]
                    },
                    {
                        id: 2, company_name: 'Globex Inc', legal_name: 'Globex International', logo_url: '', icon_url: '', website: 'https://globex.com', email: 'contact@globex.com', phone: '+1 555-0200',
                        industry: 'Manufacturing', business_type: 'Private', company_size: '51-200', employee_count: 150, annual_revenue: 1200000, founded_year: 2005, 
                        description: 'Manufacturing high-quality industrial components for the automotive sector.',
                        ai_summary: 'Potential lead. Requires follow-up regarding their recent inquiry.',
                        city: 'New York', state: 'NY', country: 'USA', company_status: 'prospect', lifecycle_stage: 'lead', 
                        is_customer: false, is_partner: true, is_vendor: false, is_blacklisted: false, tax_id: 'TAX-54321', registration_number: 'REG-1234', internal_reference: 'REF-002', health_score: 70, lead_score: 60,
                        related_subscribers: [
                            { id: 5, name: 'John Smith', email: 'john@globex.com' }
                        ]
                    }
                ];

                const loadCompanies = async () => {
                    if (!props.subscriberId) return;
                    loading.value = true;
                    error.value = '';
                    try {
                        if (props.useRealData) {
                            const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                                method: 'POST',
                                body: new URLSearchParams({
                                    action: 'ccspmailer_admin_action',
                                    admin_action: 'get_companies_for_subscriber',
                                    nonce: ccspmailer_admin.nonce,
                                    subscriber_id: props.subscriberId
                                })
                            });
                            const data = await response.json();
                            if (data.success) {
                                companies.value = data.data.companies || [];
                            } else {
                                companies.value = [];
                                error.value = data.data || 'Failed to load companies.';
                            }
                        } else {
                            await new Promise(r => setTimeout(r, 800));
                            companies.value = dummyData;
                        }
                    } catch (e) {
                        console.error('Error loading companies:', e);
                        error.value = 'An error occurred while fetching companies.';
                        companies.value = [];
                    } finally {
                        loading.value = false;
                    }
                };

                const initMediaEdit = (comp, type) => {
                    tempMediaUrl.value = type === 'logo' ? (comp.logo_url || '') : (comp.icon_url || '');
                };

                const saveCompanyMedia = async (comp, field) => {
                    if (!tempMediaUrl.value.trim()) {
                        ElNotification({ title: 'Error', message: 'Please enter a URL', type: 'error', duration: 3000, position: 'bottom-right' });
                        return;
                    }
                    savingMedia.value = true;
                    try {
                        if (props.useRealData) {
                            const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                                method: 'POST',
                                body: new URLSearchParams({
                                    action: 'ccspmailer_admin_action',
                                    admin_action: 'update_company_media',
                                    nonce: ccspmailer_admin.nonce,
                                    company_id: comp.id,
                                    field: field,
                                    url: tempMediaUrl.value
                                })
                            });
                            const data = await response.json();
                            if (!data.success) throw new Error(data.data || 'Failed to save media');
                        } else {
                            await new Promise(r => setTimeout(r, 500));
                        }

                        if (field === 'logo_url') comp.logo_url = tempMediaUrl.value;
                        else comp.icon_url = tempMediaUrl.value;

                        ElNotification({ title: 'Success', message: 'Company media updated successfully!', type: 'success', duration: 3000, position: 'bottom-right' });
                        document.body.click(); // Close popover
                    } catch (e) {
                        ElNotification({ title: 'Error', message: e.message || 'Failed to save media', type: 'error', duration: 3000, position: 'bottom-right' });
                    } finally {
                        savingMedia.value = false;
                    }
                };

                const openEditModal = async (comp) => {
                    activeEditTab.value = 'basic';
                    editModalVisible.value = true;
                    loadingEdit.value = true;
                    try {
                        // Fetch fresh data or use existing
                        let companyData = comp;
                        if (props.useRealData) {
                            const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                                method: 'POST',
                                body: new URLSearchParams({
                                    action: 'ccspmailer_admin_action',
                                    admin_action: 'get_company_data',
                                    nonce: ccspmailer_admin.nonce,
                                    company_id: comp.id
                                })
                            });
                            const data = await response.json();
                            if (data.success) companyData = data.data;
                        }
                        
                        editForm.value = JSON.parse(JSON.stringify(companyData));
                        
                        // Ensure boolean/int fallbacks
                        editForm.value.is_customer = editForm.value.is_customer ? 1 : 0;
                        editForm.value.is_partner = editForm.value.is_partner ? 1 : 0;
                        editForm.value.is_vendor = editForm.value.is_vendor ? 1 : 0;
                        editForm.value.is_blacklisted = editForm.value.is_blacklisted ? 1 : 0;

                    } catch (e) {
                        ElNotification({ title: 'Error', message: 'Failed to fetch company details for editing.', type: 'error', duration: 3000, position: 'bottom-right' });
                        editModalVisible.value = false;
                    } finally {
                        loadingEdit.value = false;
                    }
                };

                const saveCompanyData = async () => {
                    savingEdit.value = true;
                    try {
                        if (props.useRealData) {
                            const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                                method: 'POST',
                                body: new URLSearchParams({
                                    action: 'ccspmailer_admin_action',
                                    admin_action: 'save_company_data',
                                    nonce: ccspmailer_admin.nonce,
                                    company_id: editForm.value.id,
                                    company_data: JSON.stringify(editForm.value)
                                })
                            });
                            const data = await response.json();
                            if (!data.success) throw new Error(data.data || 'Failed to save company data');
                        } else {
                            await new Promise(r => setTimeout(r, 500));
                        }

                        // Update locally
                        const index = companies.value.findIndex(c => c.id === editForm.value.id);
                        if (index !== -1) {
                            companies.value[index] = JSON.parse(JSON.stringify(editForm.value));
                        }

                        ElNotification({ title: 'Success', message: 'Company data updated successfully!', type: 'success', duration: 3000, position: 'bottom-right' });
                        editModalVisible.value = false;
                    } catch (e) {
                        ElNotification({ title: 'Error', message: e.message || 'Failed to save company data', type: 'error', duration: 3000, position: 'bottom-right' });
                    } finally {
                        savingEdit.value = false;
                    }
                };

                const copyContactEmail = (email) => {
                    navigator.clipboard.writeText(email);
                    ElNotification({ title: 'Copied', message: `${email} copied to clipboard!`, type: 'success', duration: 2000, position: 'bottom-right' });
                };

                // Helpers
                const formatText = (text) => text ? text.charAt(0).toUpperCase() + text.slice(1) : '-';
                const formatCurrency = (val) => '$' + parseFloat(val || 0).toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
                const companyStatusType = (status) => ({ active: 'success', inactive: 'danger', prospect: 'warning', lead: 'info' }[status] || 'info');

                const getInitials = (name) => {
                    if (!name) return 'C';
                    const parts = name.trim().split(/\s+/);
                    if (parts.length >= 2) return (parts[0][0] + parts[1][0]).toUpperCase();
                    if (parts.length === 1) return parts[0].substring(0, 2).toUpperCase();
                    return 'C';
                };

                const getGravatarUrl = (email) => {
                    if (!email) return '';
                    const md5 = (string) => {
                        function md5cycle(x, k) { var a = x[0], b = x[1], c = x[2], d = x[3]; a = ff(a, b, c, d, k[0], 7, -680876936); d = ff(d, a, b, c, k[1], 12, -389564586); c = ff(c, d, a, b, k[2], 17, 606105819); b = ff(b, c, d, a, k[3], 22, -1044525330); a = ff(a, b, c, d, k[4], 7, -176418897); d = ff(d, a, b, c, k[5], 12, 1200080426); c = ff(c, d, a, b, k[6], 17, -1473231341); b = ff(b, c, d, a, k[7], 22, -45705983); a = ff(a, b, c, d, k[8], 7, 1770035416); d = ff(d, a, b, c, k[9], 12, -1958414417); c = ff(c, d, a, b, k[10], 17, -42063); b = ff(b, c, d, a, k[11], 22, -1990404162); a = ff(a, b, c, d, k[12], 7, 1804603682); d = ff(d, a, b, c, k[13], 12, -40341101); c = ff(c, d, a, b, k[14], 17, -1502002290); b = ff(b, c, d, a, k[15], 22, 1236535329); a = gg(a, b, c, d, k[1], 5, -165796510); d = gg(d, a, b, c, k[6], 9, -1069501632); c = gg(c, d, a, b, k[11], 14, 643717713); b = gg(b, c, d, a, k[0], 20, -373897302); a = gg(a, b, c, d, k[5], 5, -701558691); d = gg(d, a, b, c, k[10], 9, 38016083); c = gg(c, d, a, b, k[15], 14, -660478335); b = gg(b, c, d, a, k[4], 20, -405537848); a = gg(a, b, c, d, k[9], 5, 568446438); d = gg(d, a, b, c, k[14], 9, -1019803690); c = gg(c, d, a, b, k[3], 14, -187363961); b = gg(b, c, d, a, k[8], 20, 1163531501); a = gg(a, b, c, d, k[13], 5, -1444681467); d = gg(d, a, b, c, k[2], 9, -51403784); c = gg(c, d, a, b, k[7], 14, 1735328473); b = gg(b, c, d, a, k[12], 20, -1926607734); a = hh(a, b, c, d, k[5], 4, -378558); d = hh(d, a, b, c, k[8], 11, -2022574463); c = hh(c, d, a, b, k[11], 16, 1839030562); b = hh(b, c, d, a, k[14], 23, -35309556); a = hh(a, b, c, d, k[1], 4, -1530992060); d = hh(d, a, b, c, k[4], 11, 1272893353); c = hh(c, d, a, b, k[7], 16, -155497632); b = hh(b, c, d, a, k[10], 23, -1094730640); a = hh(a, b, c, d, k[13], 4, 681279174); d = hh(d, a, b, c, k[0], 11, -358537222); c = hh(c, d, a, b, k[3], 16, -722521979); b = hh(b, c, d, a, k[6], 23, 76029189); a = hh(a, b, c, d, k[9], 4, -640364487); d = hh(d, a, b, c, k[12], 11, -421815835); c = hh(c, d, a, b, k[15], 16, 530742520); b = hh(b, c, d, a, k[2], 23, -995338651); a = ii(a, b, c, d, k[0], 6, -198630844); d = ii(d, a, b, c, k[7], 10, 1126891415); c = ii(c, d, a, b, k[14], 15, -1416354905); b = ii(b, c, d, a, k[5], 21, -57434055); a = ii(a, b, c, d, k[12], 6, 1700485571); d = ii(d, a, b, c, k[3], 10, -1894986606); c = ii(c, d, a, b, k[10], 15, -1051523); b = ii(b, c, d, a, k[1], 21, -2054922799); a = ii(a, b, c, d, k[8], 6, 1873313359); d = ii(d, a, b, c, k[15], 10, -30611744); c = ii(c, d, a, b, k[6], 15, -1560198380); b = ii(b, c, d, a, k[13], 21, 1309151649); a = ii(a, b, c, d, k[4], 6, -145523070); d = ii(d, a, b, c, k[11], 10, -1120210379); c = ii(c, d, a, b, k[2], 15, 718787259); b = ii(b, c, d, a, k[9], 21, -343485551); x[0] = add32(a, x[0]); x[1] = add32(b, x[1]); x[2] = add32(c, x[2]); x[3] = add32(d, x[3]); } function cmn(q, a, b, x, s, t) { a = add32(add32(a, q), add32(x, t)); return add32((a << s) | (a >>> (32 - s)), b); } function ff(a, b, c, d, x, s, t) { return cmn((b & c) | ((~b) & d), a, b, x, s, t); } function gg(a, b, c, d, x, s, t) { return cmn((b & d) | (c & (~d)), a, b, x, s, t); } function hh(a, b, c, d, x, s, t) { return cmn(b ^ c ^ d, a, b, x, s, t); } function ii(a, b, c, d, x, s, t) { return cmn(c ^ (b | (~d)), a, b, x, s, t); } function md51(s) { var n = s.length, state = [1732584193, -271733879, -1732584194, 271733878], i; for (i = 64; i <= s.length; i += 64) { md5cycle(state, md5blk(s.substring(i - 64, i))); } s = s.substring(i - 64); var tail = [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]; for (i = 0; i < s.length; i++) tail[i >> 2] |= s.charCodeAt(i) << ((i % 4) << 3); tail[i >> 2] |= 0x80 << ((i % 4) << 3); if (i > 55) { md5cycle(state, tail); for (i = 0; i < 16; i++) tail[i] = 0; } tail[14] = n * 8; md5cycle(state, tail); return state; } function md5blk(s) { var md5blks = [], i; for (i = 0; i < 64; i += 4) { md5blks[i >> 2] = s.charCodeAt(i) + (s.charCodeAt(i + 1) << 8) + (s.charCodeAt(i + 2) << 16) + (s.charCodeAt(i + 3) << 24); } return md5blks; } var hex_chr = '0123456789abcdef'.split(''); function rhex(n) { var s = '', j = 0; for (; j < 4; j++) s += hex_chr[(n >> (j * 8 + 4)) & 0x0F] + hex_chr[(n >> (j * 8)) & 0x0F]; return s; } function hex(x) { for (var i = 0; i < x.length; i++) x[i] = rhex(x[i]); return x.join(''); } function md5(s) { return hex(md51(s)); } function add32(a, b) { return (a + b) & 0xFFFFFFFF; } return md5(string);
                    }
                };

                onMounted(() => { loadCompanies(); });

                return {
                    loading, error, companies, 
                    tempMediaUrl, savingMedia, initMediaEdit, saveCompanyMedia,
                    editModalVisible, loadingEdit, savingEdit, activeEditTab, editForm, openEditModal, saveCompanyData,
                    copyContactEmail,
                    loadCompanies, formatText, formatCurrency, companyStatusType, getInitials, getGravatarUrl,
                    useSubsGravatar: props.useSubsGravatar
                };
            }
        };

        // --- Activity Tab Component ---
        const CpsdTabActivity = {
            template: `
                <div v-if="loading" class="tab_activity_loading"><i class="fas fa-spinner fa-spin"></i></div>
                <div v-else class="tab_activity_section">
                    <div v-if="activityLogs.length > 0" style="overflow-y: auto;">
                        <el-timeline>
                            <el-timeline-item v-for="(event, index) in activityLogs" :key="index" :timestamp="event.date" placement="top" :color="event.color || '#409EFF'">
                                <el-card shadow="hover">
                                    <div class="tab_activity_item">
                                        <div class="tab_activity_icon_box" :class="event.bg_class"><i :class="event.icon"></i></div>
                                        <div class="tab_activity_content">
                                            <h4>{{ event.title }}</h4>
                                            <p>{{ event.desc }}</p>
                                            <div style="font-size: 11px; color: var(--cprtdb-text-muted); margin-top: 5px;">
                                                <span><strong>By:</strong> {{ event.actor }}</span> |
                                                <span><strong>Type:</strong> {{ event.severity }}</span>
                                                <el-popover v-if="event.metadata && Object.keys(event.metadata).length > 0" placement="top" :width="600" trigger="click" style="margin-left: 10px;">
                                                    <template #reference>
                                                        <el-button link type="primary" size="small"><i class="fas fa-info-circle"></i> Details</el-button>
                                                    </template>
                                                    <div class="tab_activity_metadata_popover">
                                                        <div v-for="(value, key) in event.metadata" :key="key" class="tab_activity_metadata_item">
                                                            <span class="tab_activity_metadata_key">{{ key }}:</span><span class="tab_activity_metadata_value">{{ value }}</span>
                                                        </div>
                                                    </div>
                                                </el-popover>
                                            </div>
                                        </div>
                                    </div>
                                </el-card>
                            </el-timeline-item>
                        </el-timeline>
                        <div style="margin-top: 15px; display: flex; justify-content: space-between; align-items: center;">
                            <span style="font-size: 12px; color: var(--cprtdb-text-secondary);">Showing {{ (activityPage - 1) * activityPerPage + 1 }} to {{ Math.min(activityPage * activityPerPage, activityTotal) }} of {{ activityTotal }}</span>
                            <el-pagination v-model:current-page="activityPage" :page-size="activityPerPage" :total="activityTotal" layout="prev, pager, next" @current-change="loadActivityLogs" />
                        </div>
                    </div>
                    <div v-else class="tab_activity_empty">
                        <i class="fas fa-inbox"></i><p>No activity yet</p>
                    </div>
                </div>
            `,
            props: {
                subscriberId: Number
            },
            setup(props) {
                const loading = ref(false);
                const activityLogs = ref([]);
                const activityPage = ref(1);
                const activityPerPage = ref(20);
                const activityTotal = ref(0);

                const loadActivityLogs = async (page = 1) => {
                    if (!props.subscriberId) return;
                    loading.value = true;
                    try {
                        const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                            method: 'POST',
                            body: new URLSearchParams({
                                action: 'ccspmailer_admin_action',
                                admin_action: 'get_subscriber_activity_logs',
                                nonce: ccspmailer_admin.nonce,
                                subscriber_id: props.subscriberId,
                                page: page,
                                per_page: activityPerPage.value
                            })
                        });
                        const data = await response.json();
                        if (data.success && data.data.logs && data.data.logs.length > 0) {
                            activityLogs.value = data.data.logs || [];
                            activityTotal.value = data.data.total || 0;
                            activityPage.value = page;
                        } else {
                            activityLogs.value = [];
                            activityTotal.value = 0;
                            activityPage.value = 1;
                        }
                    } catch (e) {
                        console.error('Error loading activity logs:', e);
                        activityLogs.value = [];
                        activityTotal.value = 0;
                    } finally {
                        loading.value = false;
                    }
                };

                onMounted(() => { loadActivityLogs(1); });

                return { loading, activityLogs, activityPage, activityPerPage, activityTotal, loadActivityLogs };
            }
        };

        // --- Send Email Modal Component ---
        // --- Send Email Modal Component ---
        const CpsdSendEmailModal = {
            template: `
                <el-dialog
                    v-model="isVisible"
                    title="Send Email"
                    width="85vw"
                    top="5vh"
                    
                    class="ccsp_send_email_modal_dialog"
                >
                    <el-form label-position="top" class="ccsp_send_email_modal_form">
                        <div class="ccsp_send_email_layout">
                            <!-- Left Column: 25% -->
                            <aside class="ccsp_send_email_sidebar">
                                
                                

                                <el-form-item label="Email Preheader">
                                    <el-input
                                        v-model="emailPreheader"
                                        type="textarea"
                                        :rows="2"
                                        placeholder="Short preheader text shown in inbox previews"
                                    />
                                </el-form-item>
                                <el-form-item label="Subject Line">
                                    <el-input v-model="emailSubject" placeholder="Enter a subject line" />
                                </el-form-item>

                                <el-form-item label="To">
                                    <el-input v-model="recipientEmail" placeholder="Recipient email" />
                                </el-form-item>

                                <el-form-item label="Reply To">
                                    <el-input v-model="replyToEmail" placeholder="Optional reply-to email" />
                                </el-form-item>

                                <el-form-item label="CC">
                                    <el-input v-model="ccEmails" placeholder="name@example.com, another@example.com" />
                                </el-form-item>

                                <el-form-item label="BCC">
                                    <el-input v-model="bccEmails" placeholder="name@example.com, another@example.com" />
                                </el-form-item>

                                
                            </aside>

                            <!-- Right Column: 75% -->
                            <section class="ccsp_send_email_main">


                                <el-form-item label="Email Content" class="ccsp_send_email_content-item">
                                    <div class="ccsp_send_email_editor_wrap">
                                        <EmailEditorPane
                                            v-model="emailBody"
                                            :editor-id="editorId"
                                            :editor-height="480"
                                            :keep-global-header="false"
                                            :keep-global-footer="false"
                                        />
                                    </div>
                                </el-form-item>
                            </section>
                        </div>
                    </el-form>

                    <template #footer>
                        <div class="ccsp_send_email_footer">
                            <el-button @click="closeModal">Cancel</el-button>
                            <el-button type="primary" :loading="sending" @click="handleSendEmail">
                                <i class="fas fa-paper-plane"></i> Send Email
                            </el-button>
                        </div>
                    </template>
                </el-dialog>
            `,
            props: {
                visible: Boolean,
                subscriber: Object
            },
            emits: ['update:visible'],
            components: { EmailEditorPane },
            setup(props, { emit }) {
                const isVisible = computed({
                    get: () => props.visible,
                    set: (val) => emit('update:visible', val)
                });

                const recipientEmail = ref(props.subscriber?.email || '');
                const emailSubject = ref('');
                const emailPreheader = ref('');
                const ccEmails = ref('');
                const bccEmails = ref('');
                const replyToEmail = ref('');
                const emailBody = ref('');
                const sending = ref(false);

                const editorId = computed(() => `ccsp_subscriber_send_email_${props.subscriber?.id || 'new'}`);

                const resetForm = () => {
                    recipientEmail.value = props.subscriber?.email || '';
                    emailSubject.value = '';
                    emailPreheader.value = '';
                    ccEmails.value = '';
                    bccEmails.value = '';
                    replyToEmail.value = '';
                    emailBody.value = '';
                };

                watch(() => props.visible, (open) => {
                    if (open) {
                        resetForm();
                    }
                });

                const validateEmailList = (value) => {
                    if (!value) return true;

                    return value
                        .split(/[,;\n]+/)
                        .map(v => v.trim())
                        .filter(Boolean)
                        .every(v => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v));
                };

                const closeModal = () => {
                    isVisible.value = false;
                };

                const handleSendEmail = async () => {
                    if (!recipientEmail.value.trim()) {
                        ElNotification({ title: 'Error', message: 'Please enter a recipient email address.', type: 'error' });
                        return;
                    }

                    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(recipientEmail.value.trim())) {
                        ElNotification({ title: 'Error', message: 'The recipient email address is invalid.', type: 'error' });
                        return;
                    }

                    if (!emailSubject.value.trim()) {
                        ElNotification({ title: 'Error', message: 'Please enter a subject line.', type: 'error' });
                        return;
                    }

                    if (!emailBody.value || !emailBody.value.trim()) {
                        ElNotification({ title: 'Error', message: 'Please enter the email content.', type: 'error' });
                        return;
                    }

                    if (!validateEmailList(ccEmails.value) || !validateEmailList(bccEmails.value)) {
                        ElNotification({ title: 'Error', message: 'Please enter valid CC/BCC email addresses separated by commas.', type: 'error' });
                        return;
                    }

                    sending.value = true;

                    try {
                        const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                            body: new URLSearchParams({
                                action: 'ccspmailer_admin_action',
                                admin_action: 'send_manual_email_to_subscriber',
                                nonce: window.ccspmailer_admin?.nonce || '',
                                subscriber_id: props.subscriber?.id || 0,
                                email_to: recipientEmail.value.trim(),
                                subject: emailSubject.value.trim(),
                                preheader: emailPreheader.value.trim(),
                                cc_emails: ccEmails.value.trim(),
                                bcc_emails: bccEmails.value.trim(),
                                reply_to_email: replyToEmail.value.trim(),
                                email_body: emailBody.value
                            })
                        });

                        const data = await response.json();

                        if (data && data.success) {
                            ElNotification({
                                title: 'Success',
                                message: data.data?.message || 'Email sent successfully.',
                                type: 'success',
                                duration: 4000,
                                position: 'bottom-right'
                            });
                            closeModal();
                            resetForm();
                        } else {
                            ElNotification({
                                title: 'Error',
                                message: data?.data?.message || data?.message || 'Failed to send email.',
                                type: 'error',
                                duration: 4000,
                                position: 'bottom-right'
                            });
                        }
                    } catch (e) {
                        console.error('Send email failed:', e);
                        ElNotification({
                            title: 'Error',
                            message: 'Failed to send email. Please try again.',
                            type: 'error'
                        });
                    } finally {
                        sending.value = false;
                    }
                };

                return {
                    isVisible,
                    recipientEmail,
                    emailSubject,
                    emailPreheader,
                    ccEmails,
                    bccEmails,
                    replyToEmail,
                    emailBody,
                    sending,
                    editorId,
                    closeModal,
                    handleSendEmail
                };
            }
        };


        // --- Emails Tab Component ---
        const CpsdTabEmails = {
            template: `
                <div v-if="loading" class="tab_emails_loading"><i class="fas fa-spinner fa-spin"></i><p>Loading email & engagement data...</p></div>
                <div v-else>
                    <div class="tab_emails_action_bar">
                        <el-button type="primary" size="small" @click="showEmailModal = true">
                            <i class="fas fa-paper-plane"></i> Send Email Now
                        </el-button>
                    </div>

                    <div class="tab_emails_table_section">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 15px;">
                            <h4><i class="fas fa-envelope text-primary"></i> Sent Emails ({{ emailLogs.total }})</h4>
                            <el-tag v-if="emailLogs.total > 0" type="info" effect="light">{{ (emailPage - 1) * emailPerPage + 1 }}-{{ Math.min(emailPage * emailPerPage, emailLogs.total) }} of {{ emailLogs.total }}</el-tag>
                        </div>
                        <el-table v-if="emailLogs.data.length > 0" :data="emailLogs.data" stripe style="width: 100%">
                            <el-table-column prop="subject" label="Subject" min-width="280" show-overflow-tooltip>
                                <template #default="scope">
                                    <div style="display: flex; align-items: center; gap: 8px;"><i class="fas fa-envelope" style="color: var(--cprtdb-text-muted);"></i> {{ scope.row.subject }}</div>
                                </template>
                            </el-table-column>
                            <el-table-column prop="campaign" label="Campaign" width="150" show-overflow-tooltip />
                            <el-table-column label="Status" width="100" align="center">
                                <template #default="scope">
                                    <el-tag :type="scope.row.status === 'sent' ? 'success' : scope.row.status === 'pending' ? 'warning' : 'danger'" size="small" effect="light">{{ scope.row.status }}</el-tag>
                                </template>
                            </el-table-column>
                            <el-table-column label="Opens" width="80" align="center">
                                <template #default="scope"><span><i class="fas fa-envelope-open" style="color: var(--cprtdb-success);"></i> {{ scope.row.opens }}</span></template>
                            </el-table-column>
                            <el-table-column label="Clicks" width="80" align="center">
                                <template #default="scope"><span><i class="fas fa-mouse-pointer" style="color: var(--cprtdb-warning);"></i> {{ scope.row.clicks }}</span></template>
                            </el-table-column>
                            <el-table-column prop="sent_at" label="Sent At" width="160" />
                        </el-table>
                        <div v-else class="tab_emails_empty_inline"><i class="fas fa-inbox"></i><p>No emails sent yet</p></div>
                        <div v-if="emailLogs.total > 0" style="margin-top: 15px; display: flex; justify-content: flex-end;">
                            <el-pagination v-model:current-page="emailPage" :page-size="emailPerPage" :total="emailLogs.total" layout="prev, pager, next" @current-change="loadEmails" />
                        </div>
                    </div>

                    <div class="tab_emails_table_section" style="margin-top: 25px;">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 15px;">
                            <h4><i class="fas fa-layer-group text-success"></i> Active Sequences ({{ sequences.total }})</h4>
                            <el-tag v-if="sequences.total > 0" type="success" effect="light">Active</el-tag>
                        </div>
                        <el-table v-if="sequences.data.length > 0" :data="sequences.data" stripe>
                            <el-table-column prop="name" label="Sequence Name" min-width="200" show-overflow-tooltip />
                            <el-table-column label="Progress" width="120">
                                <template #default="scope"><el-progress :percentage="parseInt(scope.row.progress)" :color="parseInt(scope.row.progress) > 75 ? '#67c23a' : '#e6a23c'" :stroke-width="6" /></template>
                            </el-table-column>
                            <el-table-column label="Status" width="100" align="center">
                                <template #default="scope"><el-tag :type="scope.row.status === 'Active' ? 'success' : 'warning'" size="small" effect="dark">{{ scope.row.status }}</el-tag></template>
                            </el-table-column>
                            <el-table-column prop="next_step" label="Next Step" min-width="150" show-overflow-tooltip />
                            <el-table-column prop="next_execution" label="Next Send" width="160" />
                        </el-table>
                        <div v-else class="tab_emails_empty_inline"><i class="fas fa-sitemap"></i><p>No active sequences</p></div>
                    </div>

                    <div class="tab_emails_table_section" style="margin-top: 25px;">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 15px;">
                            <h4><i class="fas fa-robot text-info"></i> Active Automations ({{ automations.total }})</h4>
                            <el-tag v-if="automations.total > 0" type="info" effect="light">Running</el-tag>
                        </div>
                        <el-table v-if="automations.data.length > 0" :data="automations.data" stripe>
                            <el-table-column prop="name" label="Automation" min-width="200" show-overflow-tooltip />
                            <el-table-column prop="trigger" label="Trigger" width="120" />
                            <el-table-column label="Status" width="110" align="center">
                                <template #default="scope"><el-tag :type="scope.row.status === 'Running' ? 'success' : scope.row.status === 'Completed' ? 'info' : 'danger'" size="small" effect="light">{{ scope.row.status }}</el-tag></template>
                            </el-table-column>
                            <el-table-column prop="progress" label="Progress" width="120" />
                            <el-table-column prop="added_at" label="Started" width="160" />
                        </el-table>
                        <div v-else class="tab_emails_empty_inline"><i class="fas fa-cogs"></i><p>No active automations</p></div>
                    </div>

                    <cpsd-send-email-modal v-model:visible="showEmailModal" :subscriber="subscriber" />
                </div>
            `,
            props: {
                subscriber: Object
            },
            components: { CpsdSendEmailModal },
            setup(props) {
                const loading = ref(false);
                const emailLogs = ref({ data: [], total: 0 });
                const emailPage = ref(1);
                const emailPerPage = ref(10);
                const sequences = ref({ data: [], total: 0 });
                const automations = ref({ data: [], total: 0 });
                const showEmailModal = ref(false);

                const loadEmails = async (page = 1) => {
                    if (!props.subscriber.id) return;
                    loading.value = true;
                    try {
                        const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                            method: 'POST',
                            body: new URLSearchParams({
                                action: 'ccspmailer_admin_action',
                                admin_action: 'get_subscriber_emails',
                                nonce: ccspmailer_admin.nonce,
                                subscriber_id: props.subscriber.id,
                                page: page,
                                per_page: emailPerPage.value
                            })
                        });
                        const data = await response.json();
                        if (data.success && data.data) {
                            emailLogs.value.data = data.data.emails || [];
                            emailLogs.value.total = data.data.counts?.total_emails || 0;
                            sequences.value.data = data.data.sequences || [];
                            sequences.value.total = data.data.counts?.total_sequences || 0;
                            automations.value.data = data.data.automations || [];
                            automations.value.total = data.data.counts?.total_automations || 0;
                        } else {
                            emailLogs.value = { data: [], total: 0 };
                            sequences.value = { data: [], total: 0 };
                            automations.value = { data: [], total: 0 };
                        }
                    } catch (e) {
                        console.error('Error loading emails tab data:', e);
                        emailLogs.value = { data: [], total: 0 };
                        sequences.value = { data: [], total: 0 };
                        automations.value = { data: [], total: 0 };
                    } finally {
                        loading.value = false;
                    }
                };

                onMounted(() => { loadEmails(1); });

                return { loading, emailLogs, emailPage, emailPerPage, loadEmails, sequences, automations, showEmailModal };
            }
        };

        // --- Purchases Tab Component ---
        // --- Purchases Tab Component ---
        const CpsdTabPurchases = {
            template: `
                <div class="tab_purchases_wrapper">
                    <!-- Loading Skeleton -->
                    <div v-if="loading" class="tab_purchases_skeleton_layout">
                        <div class="tab_purchases_skeleton_stats">
                            <el-skeleton :rows="2" animated v-for="i in 4" :key="i" />
                        </div>
                        <el-skeleton :rows="8" animated />
                    </div>

                    <!-- Error State -->
                    <div v-else-if="error" class="tab_purchases_error_state">
                        <i class="fas fa-exclamation-triangle"></i>
                        <p>{{ error }}</p>
                        <el-button type="primary" size="small" @click="loadPurchases(1)">Retry</el-button>
                    </div>

                    <!-- Content -->
                    <div v-else-if="purchases.data && purchases.data.length > 0" class="tab_purchases_content">
                        
                        <!-- VIP Badge -->
                        <div v-if="purchases.total_revenue > 1000" class="tab_purchases_vip_badge">
                            <i class="fas fa-crown"></i> VIP Customer
                        </div>

                        <!-- Hero Stats Grid -->
                        <div class="tab_purchases_stats_grid">
                            <div class="tab_purchases_stat_card bg-success-light">
                                <div class="tab_purchases_stat_icon text-success"><i class="fas fa-dollar-sign"></i></div>
                                <div class="tab_purchases_stat_info">
                                    <span class="tab_purchases_stat_label">Total Spend</span>
                                    <h2 class="tab_purchases_stat_value">{{ formatCurrency(purchases.total_revenue) }}</h2>
                                </div>
                            </div>
                            <div class="tab_purchases_stat_card bg-primary-light">
                                <div class="tab_purchases_stat_icon text-primary"><i class="fas fa-shopping-cart"></i></div>
                                <div class="tab_purchases_stat_info">
                                    <span class="tab_purchases_stat_label">Total Orders</span>
                                    <h2 class="tab_purchases_stat_value">{{ purchases.total }}</h2>
                                </div>
                            </div>
                            <div class="tab_purchases_stat_card bg-warning-light">
                                <div class="tab_purchases_stat_icon text-warning"><i class="fas fa-box"></i></div>
                                <div class="tab_purchases_stat_info">
                                    <span class="tab_purchases_stat_label">Total Items</span>
                                    <h2 class="tab_purchases_stat_value">{{ purchases.total_items || 0 }}</h2>
                                </div>
                            </div>
                            <div class="tab_purchases_stat_card bg-info-light">
                                <div class="tab_purchases_stat_icon text-info"><i class="fas fa-chart-line"></i></div>
                                <div class="tab_purchases_stat_info">
                                    <span class="tab_purchases_stat_label">Avg Order Value</span>
                                    <h2 class="tab_purchases_stat_value">{{ formatCurrency(purchases.total_revenue / (purchases.total || 1)) }}</h2>
                                </div>
                            </div>
                        </div>

                        <div class="tab_purchases_main_layout">
                            <!-- Purchase History Table -->
                            <div class="tab_purchases_card tab_purchases_table_card">
                                <div class="tab_purchases_card_header">
                                    <h3><i class="fas fa-history text-primary"></i> Purchase History</h3>
                                </div>
                                <div class="tab_purchases_table_wrap">
                                    <el-table :data="purchases.data" stripe style="width: 100%">
                                        <el-table-column prop="order_id" label="Order ID" width="120">
                                            <template #default="scope">
                                                <span class="tab_purchases_order_id">#{{ scope.row.order_id }}</span>
                                            </template>
                                        </el-table-column>
                                        <el-table-column prop="product" label="Product / Items" min-width="250" show-overflow-tooltip />
                                        <el-table-column label="Amount" width="120" align="right">
                                            <template #default="scope">
                                                <span class="tab_purchases_amount">{{ formatCurrency(scope.row.amount) }}</span>
                                            </template>
                                        </el-table-column>
                                        <el-table-column label="Status" width="120" align="center">
                                            <template #default="scope">
                                                <el-tag 
                                                    :type="purchaseStatusType(scope.row.status)" 
                                                    effect="dark" 
                                                    size="small"
                                                    class="tab_purchases_status_tag"
                                                >
                                                    <i :class="purchaseStatusIcon(scope.row.status)" style="margin-right: 4px;"></i>
                                                    {{ formatText(scope.row.status) }}
                                                </el-tag>
                                            </template>
                                        </el-table-column>
                                        <el-table-column prop="date" label="Date" width="150" align="right">
                                            <template #default="scope">
                                                <div class="tab_purchases_date_cell">
                                                    <i class="far fa-calendar"></i> {{ formatDate(scope.row.date) }}
                                                </div>
                                            </template>
                                        </el-table-column>
                                    </el-table>
                                </div>
                                <div class="tab_purchases_pagination">
                                    <span class="tab_purchases_pagination_text">
                                        Showing {{ (purchasePage - 1) * purchasePerPage + 1 }} to {{ Math.min(purchasePage * purchasePerPage, purchases.total) }} of {{ purchases.total }}
                                    </span>
                                    <el-pagination 
                                        v-model:current-page="purchasePage" 
                                        :page-size="purchasePerPage" 
                                        :total="purchases.total" 
                                        layout="prev, pager, next" 
                                        @current-change="loadPurchases" 
                                        small 
                                        background
                                    />
                                </div>
                            </div>

                            <!-- Active Subscriptions Panel -->
                            <div class="tab_purchases_card tab_purchases_subscriptions_card" v-if="subscriptions && subscriptions.length > 0">
                                <div class="tab_purchases_card_header">
                                    <h3><i class="fas fa-sync-alt text-success"></i> Active Subscriptions</h3>
                                </div>
                                <div class="tab_purchases_subscriptions_list">
                                    <div v-for="sub in subscriptions" :key="sub.id" class="tab_purchases_sub_item">
                                        <div class="tab_purchases_sub_icon" :class="sub.status === 'active' ? 'bg-success-light' : 'bg-warning-light'">
                                            <i class="fas fa-leaf" :class="sub.status === 'active' ? 'text-success' : 'text-warning'"></i>
                                        </div>
                                        <div class="tab_purchases_sub_info">
                                            <h4>{{ sub.name }}</h4>
                                            <span>Next Billing: {{ formatDate(sub.next_billing) }}</span>
                                        </div>
                                        <div class="tab_purchases_sub_price">
                                            {{ formatCurrency(sub.amount) }}
                                            <small>/ {{ sub.cycle }}</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Empty State -->
                    <div v-else class="tab_purchases_empty_state">
                        <div class="tab_purchases_empty_icon">
                            <i class="fas fa-shopping-bag"></i>
                        </div>
                        <h3>No Purchases Yet</h3>
                        <p>This subscriber hasn't made any purchases. Once they do, their history will appear here.</p>
                    </div>
                </div>
            `,
            props: {
                subscriberId: Number,
                useRealData: {
                    type: Boolean,
                    default: true
                }
            },
            setup(props) {
                const loading = ref(false);
                const error = ref('');
                const purchases = ref({ data: [], total: 0, total_revenue: 0, total_items: 0 });
                const subscriptions = ref([]);
                const purchasePage = ref(1);
                const purchasePerPage = ref(10);

                const dummyData = {
                    purchases: {
                        data: [
                            { order_id: 'WC-1028', product: 'Enterprise License (Annual)', amount: 499.00, status: 'completed', date: '2023-10-15 10:30:00' },
                            { order_id: 'WC-1025', product: 'Premium Support Add-on', amount: 99.00, status: 'completed', date: '2023-09-01 14:20:00' },
                            { order_id: 'WC-1020', product: 'Marketing Automation Pro', amount: 199.50, status: 'pending', date: '2023-10-20 09:15:00' },
                            { order_id: 'WC-1015', product: 'Custom Setup Fee', amount: 250.00, status: 'refunded', date: '2023-08-11 11:00:00' }
                        ],
                        total: 12,
                        total_revenue: 1248.50,
                        total_items: 18
                    },
                    subscriptions: [
                        { id: 1, name: 'Monthly Maintenance', amount: 49.00, cycle: 'month', next_billing: '2023-11-01', status: 'active' },
                        { id: 2, name: 'Email Credits (10k)', amount: 20.00, cycle: 'month', next_billing: '2023-11-05', status: 'active' }
                    ]
                };

                const loadPurchases = async (page = 1) => {
                    if (!props.subscriberId) return;
                    loading.value = true;
                    error.value = '';
                    try {
                        if (props.useRealData) {
                            const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                                method: 'POST',
                                body: new URLSearchParams({
                                    action: 'ccspmailer_admin_action',
                                    admin_action: 'get_subscriber_purchases',
                                    nonce: ccspmailer_admin.nonce,
                                    subscriber_id: props.subscriberId,
                                    page: page,
                                    per_page: purchasePerPage.value
                                })
                            });
                            const data = await response.json();
                            if (data.success) {
                                purchases.value = data.data.purchases || { data: [], total: 0, total_revenue: 0, total_items: 0 };
                                subscriptions.value = data.data.subscriptions || [];
                            } else {
                                throw new Error(data.data || 'Failed to load purchases.');
                            }
                        } else {
                            await new Promise(r => setTimeout(r, 800));
                            purchases.value = dummyData.purchases;
                            subscriptions.value = dummyData.subscriptions;
                        }
                    } catch (e) {
                        console.error('Error loading purchases:', e);
                        error.value = e.message || 'An error occurred while fetching purchases.';
                        purchases.value = { data: [], total: 0, total_revenue: 0, total_items: 0 };
                        ElNotification({ title: 'Error', message: error.value, type: 'error', duration: 3000, position: 'bottom-right' });
                    } finally {
                        loading.value = false;
                    }
                };

                // Helpers
                const formatText = (text) => text ? text.charAt(0).toUpperCase() + text.slice(1) : '-';
                const formatCurrency = (val) => '$' + parseFloat(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                const formatDate = (value) => {
                    if (!value) return '-';
                    const d = new Date(value);
                    if (isNaN(d.getTime())) return value;
                    return d.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
                };
                const purchaseStatusType = (status) => ({ completed: 'success', pending: 'warning', failed: 'danger', refunded: 'info', processing: 'primary' }[status] || 'info');
                const purchaseStatusIcon = (status) => ({ completed: 'fas fa-check-circle', pending: 'fas fa-hourglass-half', failed: 'fas fa-times-circle', refunded: 'fas fa-undo', processing: 'fas fa-cog' }[status] || 'fas fa-circle');

                onMounted(() => { loadPurchases(1); });

                return {
                    loading, error, purchases, subscriptions, purchasePage, purchasePerPage, loadPurchases,
                    formatText, formatCurrency, formatDate, purchaseStatusType, purchaseStatusIcon
                };
            }
        };

        // --- Notes Tab Component ---
        // --- Notes Tab Component ---
        const CpsdTabNotes = {
            template: `
                <div class="tab_notes_wrapper">
                    <!-- Loading State -->
                    <div v-if="loading" class="tab_notes_skeleton_layout">
                        <div class="tab_notes_list_panel">
                            <el-skeleton :rows="8" animated />
                        </div>
                        <div class="tab_notes_detail_panel">
                            <el-skeleton :rows="12" animated />
                        </div>
                    </div>

                    <!-- Main Content -->
                    <div v-else class="tab_notes_layout">
                        
                        <!-- Left: List & Add Panel -->
                        <div class="tab_notes_list_panel">
                            <!-- Add Note Form -->
                            <div class="tab_notes_add_form">
                                <el-input v-model="newNoteTitle" placeholder="Note Title (optional)" size="small" clearable style="margin-bottom: 8px;"></el-input>
                                <el-input 
                                    v-model="newNoteContent" 
                                    type="textarea" 
                                    :rows="3" 
                                    placeholder="Add a note about this contact..."
                                    size="small"
                                ></el-input>
                                <div class="tab_notes_add_actions">
                                    <div class="tab_notes_form_selects">
                                        <el-select v-model="newNoteType" size="small" placeholder="Type" style="width: 100px;">
                                            <el-option label="General" value="general"></el-option>
                                            <el-option label="Call" value="call"></el-option>
                                            <el-option label="Meeting" value="meeting"></el-option>
                                            <el-option label="Email" value="email"></el-option>
                                            <el-option label="Reminder" value="reminder"></el-option>
                                        </el-select>
                                        <el-select v-model="newNotePriority" size="small" placeholder="Priority" style="width: 100px;">
                                            <el-option label="Low" value="low"></el-option>
                                            <el-option label="Normal" value="normal"></el-option>
                                            <el-option label="High" value="high"></el-option>
                                            <el-option label="Urgent" value="urgent"></el-option>
                                        </el-select>
                                    </div>
                                    <div class="tab_notes_form_actions">
                                        <el-tooltip content="Pin to top" placement="top">
                                            <el-button circle size="small" :type="isNewNotePinned ? 'warning' : 'default'" @click="isNewNotePinned = !isNewNotePinned">
                                                <i class="fas fa-thumbtack"></i>
                                            </el-button>
                                        </el-tooltip>
                                        <el-button type="primary" size="small" :loading="savingNote" @click="saveNote">
                                            <i class="fas fa-plus"></i> Add
                                        </el-button>
                                    </div>
                                </div>
                            </div>

                            <!-- Search & Filter (Mock) -->
                            <div class="tab_notes_list_header">
                                <span>Notes ({{ notes.data.length }})</span>
                            </div>

                            <!-- Notes List -->
                            <div class="tab_notes_scroll_list">
                                <div v-if="notes.data && notes.data.length > 0">
                                    <div 
                                        v-for="note in notes.data" 
                                        :key="note.id" 
                                        class="tab_notes_list_item" 
                                        :class="{
                                            'active': activeNoteId === note.id,
                                            'is-pinned': note.is_pinned,
                                            'priority-urgent': note.priority === 'urgent',
                                            'priority-high': note.priority === 'high'
                                        }"
                                        @click="selectNote(note.id)"
                                    >
                                        <div class="tab_notes_item_header">
                                            <span class="tab_notes_title">
                                                <i v-if="note.is_pinned" class="fas fa-thumbtack tab_notes_pin_icon"></i>
                                                {{ note.note_title || 'Untitled Note' }}
                                            </span>
                                            <el-tag size="small" effect="dark" :type="notePriorityType(note.priority)">{{ formatText(note.priority) }}</el-tag>
                                        </div>
                                        <p class="tab_notes_excerpt">{{ note.note_excerpt || note.note_content }}</p>
                                        <div class="tab_notes_meta">
                                            <el-tag size="small" effect="plain" type="info"><i :class="noteTypeIcon(note.note_type)" style="margin-right: 4px;"></i> {{ formatText(note.note_type) }}</el-tag>
                                            <span class="tab_notes_date"><i class="far fa-clock"></i> {{ formatDate(note.created_at, true) }}</span>
                                        </div>
                                    </div>
                                </div>
                                <div v-else class="tab_notes_empty_inline">
                                    <i class="fas fa-sticky-note"></i>
                                    <p>No notes yet. Add one above!</p>
                                </div>
                            </div>
                        </div>

                        <!-- Right: Detail Panel -->
                        <div class="tab_notes_detail_panel">
                            <div v-if="activeNote" class="tab_notes_detail_content">
                                <div class="tab_notes_detail_header">
                                    <div class="tab_notes_header_left">
                                        <h2>{{ activeNote.note_title || 'Note Details' }}</h2>
                                        <div class="tab_notes_detail_sub">
                                            <span class="tab_notes_author_chip">
                                                <div class="tab_notes_avatar">{{ activeNote.author ? activeNote.author.charAt(0).toUpperCase() : 'A' }}</div>
                                                {{ activeNote.author || 'Admin' }}
                                            </span>
                                            <span><i class="far fa-clock"></i> {{ formatDate(activeNote.created_at, true) }}</span>
                                            <el-tag size="small" effect="dark" :type="notePriorityType(activeNote.priority)"><i class="fas fa-flag" style="margin-right:4px;"></i> {{ formatText(activeNote.priority) }}</el-tag>
                                            <el-tag size="small" effect="light" type="info"><i :class="noteTypeIcon(activeNote.note_type)" style="margin-right:4px;"></i> {{ formatText(activeNote.note_type) }}</el-tag>
                                        </div>
                                    </div>
                                    <div class="tab_notes_actions">
                                        <el-tooltip content="Pin/Unpin Note" placement="top">
                                            <el-button circle size="small" :type="activeNote.is_pinned ? 'warning' : 'default'" @click="togglePinNote(activeNote)">
                                                <i class="fas fa-thumbtack"></i>
                                            </el-button>
                                        </el-tooltip>
                                        <el-tooltip content="Edit Note (Coming Soon)" placement="top">
                                            <el-button circle size="small" type="primary" plain disabled>
                                                <i class="fas fa-edit"></i>
                                            </el-button>
                                        </el-tooltip>
                                        <el-tooltip content="Delete Note" placement="top">
                                            <el-button circle size="small" type="danger" plain @click="deleteNote(activeNote.id)">
                                                <i class="fas fa-trash"></i>
                                            </el-button>
                                        </el-tooltip>
                                    </div>
                                </div>

                                <el-divider style="margin: 16px 0;" />

                                <div class="tab_notes_content_body" v-html="formatNoteContent(activeNote.note_content)"></div>

                                <!-- AI Summary Box -->
                                <div v-if="activeNote.ai_summary" class="tab_notes_ai_box">
                                    <h4><i class="fas fa-robot"></i> AI Summary</h4>
                                    <p>{{ activeNote.ai_summary }}</p>
                                </div>

                                <!-- Attachments -->
                                <div class="tab_notes_attachments" v-if="activeNote.attachments && activeNote.attachments.length > 0">
                                    <h4><i class="fas fa-paperclip"></i> Attachments ({{ activeNote.attachments.length }})</h4>
                                    <div class="tab_notes_attachment_list">
                                        <div v-for="(att, i) in activeNote.attachments" :key="i" class="tab_notes_attachment_item">
                                            <i class="fas fa-file-alt"></i>
                                            <span>{{ att.name || att.file_name }}</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Comments Section -->
                                <div class="tab_notes_comments_section">
                                    <h4><i class="fas fa-comments"></i> Comments ({{ activeNote.comments ? activeNote.comments.length : 0 }})</h4>
                                    <div class="tab_notes_add_comment">
                                        <el-input v-model="newCommentContent" placeholder="Write a comment..." size="default" @keyup.enter="addComment(activeNote)" />
                                        <el-button type="primary" @click="addComment(activeNote)"><i class="fas fa-paper-plane"></i></el-button>
                                    </div>
                                    <div class="tab_notes_comment_list" v-if="activeNote.comments && activeNote.comments.length > 0">
                                        <div v-for="(cmt, i) in activeNote.comments" :key="i" class="tab_notes_comment_item">
                                            <div class="tab_notes_comment_avatar">{{ cmt.author ? cmt.author.charAt(0).toUpperCase() : 'A' }}</div>
                                            <div class="tab_notes_comment_body">
                                                <div class="tab_notes_comment_head">
                                                    <strong>{{ cmt.author || 'Admin' }}</strong>
                                                    <span>{{ formatDate(cmt.date, true) }}</span>
                                                </div>
                                                <p>{{ cmt.content }}</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div v-else class="tab_notes_empty_comment">
                                        <p>No comments yet. Start the conversation!</p>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Empty Detail State -->
                            <div v-else class="tab_notes_empty_detail">
                                <i class="fas fa-arrow-left"></i>
                                <h3>Select a note to view details</h3>
                                <p>Or create a new one from the left panel.</p>
                            </div>
                        </div>
                    </div>
                </div>
            `,
            props: {
                subscriberId: Number,
                useRealData: {
                    type: Boolean,
                    default: true
                }
            },
            setup(props) {
                const loading = ref(false);
                const notes = ref({ data: [] });
                const activeNoteId = ref(null);

                const newNoteTitle = ref('');
                const newNoteContent = ref('');
                const newNoteType = ref('general');
                const newNotePriority = ref('normal');
                const isNewNotePinned = ref(false);
                const savingNote = ref(false);
                const newCommentContent = ref('');

                const dummyData = [
                    {
                        id: 1,
                        note_title: 'Discussed pricing and timeline',
                        note_content: 'Met with John Smith to discuss the pricing structure and implementation timeline for the Enterprise plan.\n\nHe seemed very interested and agreed to the 6-8 week timeline. Need to follow up with a formal proposal next week.',
                        note_type: 'meeting',
                        priority: 'high',
                        is_pinned: true,
                        author: 'Sandeep',
                        created_at: '2023-10-24 09:15:00',
                        comments: [
                            { author: 'Admin', content: 'Great job! Make sure to cc me on the proposal.', date: '2023-10-24 10:00:00' }
                        ]
                    },
                    {
                        id: 2,
                        note_title: 'Follow up call scheduled',
                        note_content: 'Scheduled a follow-up call for next Tuesday to go over the contract details.',
                        note_type: 'call',
                        priority: 'normal',
                        is_pinned: false,
                        author: 'System',
                        created_at: '2023-10-25 14:20:00',
                        comments: []
                    },
                    {
                        id: 3,
                        note_title: 'Requested feature customization',
                        note_content: 'Client requested a custom integration with their internal CRM. Need to check with the dev team if this is possible within the current scope.',
                        note_type: 'reminder',
                        priority: 'urgent',
                        is_pinned: true,
                        author: 'Sandeep',
                        created_at: '2023-10-26 11:30:00',
                        comments: []
                    }
                ];

                const activeNote = computed(() => {
                    if (!activeNoteId.value || !notes.value.data) return null;
                    return notes.value.data.find(n => n.id === activeNoteId.value) || null;
                });

                const sortNotes = (list) => {
                    return list.sort((a, b) => {
                        const pinnedA = a.is_pinned ? 1 : 0;
                        const pinnedB = b.is_pinned ? 1 : 0;
                        if (pinnedB !== pinnedA) return pinnedB - pinnedA;
                        return new Date(b.created_at) - new Date(a.created_at);
                    });
                };

                const loadNotes = async () => {
                    if (!props.subscriberId) return;
                    loading.value = true;

                    try {
                        if (props.useRealData) {
                            const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                                method: 'POST',
                                body: new URLSearchParams({
                                    action: 'ccspmailer_admin_action',
                                    admin_action: 'get_subscriber_notes_new',
                                    nonce: ccspmailer_admin.nonce,
                                    subscriber_id: props.subscriberId
                                })
                            });
                            const data = await response.json();
                            if (data.success) {
                                notes.value = { data: Array.isArray(data.data.notes) ? sortNotes(data.data.notes) : [] };
                                if (notes.value.data.length > 0 && !activeNoteId.value) {
                                    activeNoteId.value = notes.value.data[0].id;
                                }
                            } else {
                                notes.value = { data: [] };
                                ElNotification({ title: 'Info', message: 'No notes found for this subscriber.', type: 'info', duration: 3000, position: 'bottom-right' });
                            }
                        } else {
                            await new Promise(r => setTimeout(r, 500));
                            notes.value = { data: sortNotes(dummyData.slice()) };
                            if (notes.value.data.length > 0) activeNoteId.value = notes.value.data[0].id;
                        }
                    } catch (error) {
                        console.error('Error loading notes:', error);
                        notes.value = { data: [] };
                        ElNotification({ title: 'Error', message: 'Failed to load notes.', type: 'error', duration: 3000, position: 'bottom-right' });
                    } finally {
                        loading.value = false;
                    }
                };

                const saveNote = async () => {
                    if (!newNoteContent.value.trim()) {
                        ElNotification({ title: 'Error', message: 'Please enter note content', type: 'error', duration: 3000, position: 'bottom-right' });
                        return;
                    }

                    savingNote.value = true;

                    try {
                        if (props.useRealData) {
                            const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                                method: 'POST',
                                body: new URLSearchParams({
                                    action: 'ccspmailer_admin_action',
                                    admin_action: 'save_subscriber_note_new',
                                    nonce: ccspmailer_admin.nonce,
                                    subscriber_id: props.subscriberId,
                                    note_title: newNoteTitle.value,
                                    note_content: newNoteContent.value,
                                    note_type: newNoteType.value,
                                    note_priority: newNotePriority.value,
                                    is_pinned: isNewNotePinned.value ? 1 : 0
                                })
                            });
                            const data = await response.json();
                            if (!data.success) throw new Error(data.data || 'Failed to save note');
                            await loadNotes();
                            activeNoteId.value = data.data.note_id || activeNoteId.value;
                        } else {
                            const newNote = {
                                id: Date.now(),
                                note_title: newNoteTitle.value,
                                note_content: newNoteContent.value,
                                note_type: newNoteType.value,
                                priority: newNotePriority.value,
                                is_pinned: isNewNotePinned.value,
                                author: 'You',
                                created_at: new Date().toISOString().slice(0, 19).replace('T', ' '),
                                comments: []
                            };
                            notes.value.data.push(newNote);
                            notes.value.data = sortNotes(notes.value.data);
                            activeNoteId.value = newNote.id;
                        }

                        ElNotification({ title: 'Success', message: 'Note saved successfully!', type: 'success', duration: 3000, position: 'bottom-right' });

                        newNoteTitle.value = '';
                        newNoteContent.value = '';
                        newNoteType.value = 'general';
                        newNotePriority.value = 'normal';
                        isNewNotePinned.value = false;
                    } catch (error) {
                        ElNotification({ title: 'Error', message: error.message || 'Failed to save note', type: 'error', duration: 3000, position: 'bottom-right' });
                    } finally {
                        savingNote.value = false;
                    }
                };

                const deleteNote = async (noteId) => {
                    try {
                        await ElMessageBox.confirm('Are you sure you want to delete this note? This action cannot be undone.', 'Delete Note', {
                            confirmButtonText: 'Delete',
                            cancelButtonText: 'Cancel',
                            type: 'warning'
                        });

                        if (props.useRealData) {
                            const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                                method: 'POST',
                                body: new URLSearchParams({
                                    action: 'ccspmailer_admin_action',
                                    admin_action: 'delete_subscriber_note_new',
                                    nonce: ccspmailer_admin.nonce,
                                    subscriber_id: props.subscriberId,
                                    note_id: noteId
                                })
                            });
                            const data = await response.json();
                            if (!data.success) throw new Error(data.data || 'Failed to delete note');
                            await loadNotes();
                        } else {
                            notes.value.data = notes.value.data.filter(n => n.id !== noteId);
                            if (activeNoteId.value === noteId) activeNoteId.value = notes.value.data.length > 0 ? notes.value.data[0].id : null;
                        }

                        ElNotification({ title: 'Success', message: 'Note deleted successfully', type: 'success', duration: 3000, position: 'bottom-right' });
                    } catch (error) {
                        if (error !== 'cancel') {
                            ElNotification({ title: 'Error', message: error.message || 'Failed to delete note', type: 'error', duration: 3000, position: 'bottom-right' });
                        }
                    }
                };

                const togglePinNote = async (note) => {
                    const newPinState = note.is_pinned ? 0 : 1;

                    try {
                        if (props.useRealData) {
                            const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                                method: 'POST',
                                body: new URLSearchParams({
                                    action: 'ccspmailer_admin_action',
                                    admin_action: 'toggle_subscriber_note_pin',
                                    nonce: ccspmailer_admin.nonce,
                                    subscriber_id: props.subscriberId,
                                    note_id: note.id,
                                    is_pinned: newPinState
                                })
                            });
                            const data = await response.json();
                            if (!data.success) throw new Error(data.data || 'Failed to update pin status');
                            note.is_pinned = newPinState;
                            await loadNotes();
                        } else {
                            note.is_pinned = !note.is_pinned;
                            notes.value.data = sortNotes(notes.value.data);
                        }

                        ElNotification({ title: 'Success', message: note.is_pinned ? 'Note pinned to top' : 'Note unpinned', type: 'success', duration: 2000, position: 'bottom-right' });
                    } catch (error) {
                        ElNotification({ title: 'Error', message: error.message || 'Failed to update pin status', type: 'error', duration: 3000, position: 'bottom-right' });
                    }
                };

                const addComment = async (note) => {
                    if (!newCommentContent.value.trim()) return;

                    const commentPayload = {
                        note_id: note.id,
                        comment_content: newCommentContent.value
                    };

                    try {
                        if (props.useRealData) {
                            const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                                method: 'POST',
                                body: new URLSearchParams({
                                    action: 'ccspmailer_admin_action',
                                    admin_action: 'add_subscriber_note_comment',
                                    nonce: ccspmailer_admin.nonce,
                                    subscriber_id: props.subscriberId,
                                    note_id: note.id,
                                    comment_content: newCommentContent.value
                                })
                            });
                            const data = await response.json();
                            if (!data.success) throw new Error(data.data || 'Failed to save comment');
                            note.comments = Array.isArray(data.data.comments) ? data.data.comments : note.comments || [];
                        } else {
                            note.comments = note.comments || [];
                            note.comments.push({
                                author: 'You',
                                content: newCommentContent.value,
                                date: new Date().toISOString().slice(0, 19).replace('T', ' ')
                            });
                        }

                        newCommentContent.value = '';
                        ElNotification({ title: 'Success', message: 'Comment added', type: 'success', duration: 2500, position: 'bottom-right' });
                    } catch (error) {
                        ElNotification({ title: 'Error', message: error.message || 'Failed to add comment', type: 'error', duration: 3000, position: 'bottom-right' });
                    }
                };

                const selectNote = (id) => {
                    activeNoteId.value = id;
                };

                const formatText = (text) => text ? text.charAt(0).toUpperCase() + text.slice(1) : '-';
                const formatDate = (value, includeTime = false) => {
                    if (!value) return '-';
                    const d = new Date(value);
                    if (isNaN(d.getTime())) return value;
                    const opts = { year: 'numeric', month: 'short', day: 'numeric' };
                    if (includeTime) { opts.hour = '2-digit'; opts.minute = '2-digit'; }
                    return d.toLocaleDateString('en-US', opts);
                };
                const formatNoteContent = (content) => content ? content.replace(/\n/g, '<br/>') : '';
                const notePriorityType = (priority) => ({
                    low: 'info',
                    normal: 'primary',
                    high: 'warning',
                    urgent: 'danger'
                }[priority] || 'info');
                const noteTypeIcon = (type) => ({
                    general: 'fas fa-info-circle',
                    call: 'fas fa-phone',
                    meeting: 'fas fa-users',
                    email: 'fas fa-envelope',
                    reminder: 'fas fa-bell'
                }[type] || 'fas fa-info-circle');

                onMounted(() => { loadNotes(); });

                return {
                    loading,
                    notes,
                    activeNoteId,
                    activeNote,
                    selectNote,
                    newNoteTitle,
                    newNoteContent,
                    newNoteType,
                    newNotePriority,
                    isNewNotePinned,
                    savingNote,
                    saveNote,
                    deleteNote,
                    togglePinNote,
                    addComment,
                    newCommentContent,
                    formatText,
                    formatDate,
                    formatNoteContent,
                    notePriorityType,
                    noteTypeIcon
                };
            }
        };

        // --- Main Subscriber Details Page Component ---
        const SubscriberDetailsPage = {
            template: `
                <div class="cpsd-page">
                    <div class="cpsd-topbar">
                        <div class="cpsd-topbar-left">
                            <el-button type="text" @click="$emit('back')" class="cpsd-back-btn">
                                <i class="fas fa-arrow-left"></i> Back to subscribers
                            </el-button>
                        </div>
                        <div class="cpsd-topbar-right">
                            <el-button-group>
                                <el-button size="small" @click="refreshSubscriber" :loading="loading">
                                    <i class="fas fa-sync-alt"></i> <span class="cpsd-btn-label">Refresh</span>
                                </el-button>
                                <el-button size="small" @click="toggleAside">
                                    <i class="fas" :class="asideVisible ? 'fa-angle-right' : 'fa-angle-left'"></i>
                                    <span class="cpsd-btn-label">{{ asideVisible ? 'Hide Highlights' : 'Show Highlights' }}</span>
                                </el-button>
                            </el-button-group>
                        </div>
                    </div>

                    <div v-if="loading" class="cpsd-loading">
                        <i class="fas fa-spinner fa-spin"></i>
                        <p>Loading subscriber details...</p>
                    </div>

                    <div v-else-if="error" class="cpsd-empty-state">
                        <i class="fas fa-exclamation-triangle"></i>
                        <h3>Error loading subscriber</h3>
                        <p>{{ error }}</p>
                        <el-button type="primary" @click="fetchSubscriberDetails">Try Again</el-button>
                    </div>

                    <div v-else-if="subscriber" class="cpsd-content-wrap" :class="{ 'aside-hidden': !asideVisible }">
                        
                        <div class="cpsd-main">
                            <!-- Header Identity -->
                            <div class="cpsd-card cpsd-header-card">
                                <div class="cpsd-header-content">
                                    <div class="cpsd-header-identity">
                                        <div class="cpsd-avatar-wrap">
                                            <el-popover placement="bottom" width="360" trigger="click" @show="initAvatarEdit">
                                                <template #reference>
                                                    <div class="cpsd-avatar-wrap clickable" style="cursor: pointer;">
                                                        <img v-if="dbAvatarOrImage" :src="dbAvatarOrImage" :alt="subscriber.full_name" class="cpsd-avatar-img"  />
                                                        <div v-else class="cpsd-avatar-img cpsd-avatar-initials" >
                                                            {{ getInitials(subscriber.full_name) }}
                                                        </div>
                                                        <span class="cpsd-status-dot" :class="subscriber.status"></span>
                                                    </div>
                                                </template>

                                                <div style="padding:12px 8px;">
                                                    <h4 style="margin:0 0 8px 0;">Update Avatar URL</h4>
                                                    <el-input v-model="tempAvatarUrl" placeholder="https://example.com/avatar.jpg" clearable />
                                                    <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:10px;">
                                                        <el-button size="small" @click="tempAvatarUrl = ''">Cancel</el-button>
                                                        <el-button type="primary" size="small" :loading="savingAvatar" @click="saveSubscriberAvatar">OK</el-button>
                                                    </div>
                                                </div>
                                            </el-popover>
                                        </div>
                                        <div class="cpsd-identity-meta">
                                            <h2>{{ subscriber.full_name }}</h2>
                                            <div class="cpsd-email-link">
                                                <span>{{ subscriber.email }}</span>
                                                <el-button link type="primary" @click="copyToClipboard(subscriber.email)" style="margin-left: 8px;">
                                                    <i class="fas fa-copy"></i>
                                                </el-button>
                                            </div>
                                            <div class="cpsd-wp-info" v-if="subscriber.wp_user_id">
                                                <i class="fab fa-wordpress-simple"></i>
                                                WP ID:
                                                <a :href="getWpEditLink(subscriber.wp_user_id)" target="_blank">{{ subscriber.wp_user_id }}</a>
                                                <el-tag size="small" type="info" effect="plain" style="margin-left: 5px;">
                                                    {{ subscriber.wp_role || 'User' }}
                                                </el-tag>
                                            </div>

                                            <div style="display: flex; gap: 8px; flex-wrap: wrap; margin-top: 8px;">
                                                <el-tooltip content="Send a confirmation email to this pending subscriber" placement="top">
                                                    <el-button
                                                        v-if="subscriber.status === 'pending'"
                                                        type="warning"
                                                        size="small"
                                                        :loading="sendingDoubleOptin"
                                                        @click="handleSendDoubleOptin"
                                                    >
                                                        Send Double Opt-in Email
                                                    </el-button>
                                                </el-tooltip>

                                                <el-tooltip content="Send a new email now to this subscriber" placement="top">
                                                    <el-button
                                                        type="primary"
                                                        size="small"
                                                        @click="showSendEmailModal = true"
                                                    >
                                                        <i class="fas fa-paper-plane"></i> Send Email Now
                                                    </el-button>
                                                </el-tooltip>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="cpsd-header-taxonomy">
                                        <div class="cpsd-stat-group">
                                            <div class="cpsd-edit-item">
                                                <span class="label">Status:</span>
                                                <el-popover placement="bottom" :width="240" trigger="click">
                                                    <template #reference>
                                                        <el-tag :type="statusType(subscriber.status)" class="clickable-tag" effect="dark">
                                                            <i :class="statusIcon(subscriber.status)"></i> {{ formatText(subscriber.status) }}
                                                            <i class="fas fa-chevron-down" style="margin-left:5px; font-size:10px;"></i>
                                                        </el-tag>
                                                    </template>
                                                    <div class="cpsd-popover-content">
                                                        <el-select v-model="editForm.status" placeholder="Select status" style="width: 100%;">
                                                            <el-option label="Active" value="active"></el-option>
                                                            <el-option label="Unsubscribed" value="unsubscribed"></el-option>
                                                            <el-option label="Pending" value="pending"></el-option>
                                                            <el-option label="Bounced" value="bounced"></el-option>
                                                            <el-option label="Complained" value="complained"></el-option>
                                                            <el-option label="Admin Unsubscribed" value="admin_unsubscribed"></el-option>
                                                        </el-select>
                                                        <el-button type="primary" size="small" :loading="savingStatus" @click="saveField('status')" style="margin-top: 10px; width: 100%;">Save Change</el-button>
                                                    </div>
                                                </el-popover>
                                            </div>

                                            <div class="cpsd-edit-item">
                                                <span class="label">Type:</span>
                                                <el-popover placement="bottom" :width="240" trigger="click">
                                                    <template #reference>
                                                        <el-tag type="info" class="clickable-tag" effect="light">
                                                            <i class="fas fa-user-tag"></i> {{ formatText(subscriber.contact_type) }}
                                                            <i class="fas fa-chevron-down" style="margin-left:5px; font-size:10px;"></i>
                                                        </el-tag>
                                                    </template>
                                                    <div class="cpsd-popover-content">
                                                        <el-select v-model="editForm.contact_type" style="width: 100%;">
                                                            <el-option label="Lead" value="lead"></el-option>
                                                            <el-option label="Customer" value="customer"></el-option>
                                                            <el-option label="Subscriber" value="subscriber"></el-option>
                                                            <el-option label="VIP" value="vip"></el-option>
                                                            <el-option label="Accountant" value="accountant"></el-option>
                                                            <el-option label="Manager" value="manager"></el-option>
                                                        </el-select>
                                                        <el-button type="primary" size="small" :loading="savingType" @click="saveField('contact_type')" style="margin-top: 10px; width: 100%;">Save Change</el-button>
                                                    </div>
                                                </el-popover>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <cpsd-send-email-modal v-model:visible="showSendEmailModal" :subscriber="subscriber" />

                                <div class="cpsd-header-listgroup">
                                    <div class="cpsd-taxonomy-item">
                                        <span class="cpsd-taxonomy-label"><i class="fas fa-layer-group"></i> Lists</span>
                                        <el-popover placement="bottom" :width="350" trigger="click" @show="loadAvailableLists" :hide-after="0">
                                            <template #reference>
                                                <div class="cpsd-tags-wrap clickable">
                                                    <el-tag v-for="list in subscriber.lists" :key="list.id" size="small" type="success" effect="dark" closable @close="removeItem('list', list.id)">
                                                        <span v-if="list._removing" style="display: inline-flex; align-items: center; gap: 5px;">
                                                            <i class="fas fa-spinner fa-spin"></i> {{ list.name }}
                                                        </span>
                                                        <span v-else>{{ list.name }}</span>
                                                    </el-tag>
                                                    <span v-if="!subscriber.lists.length" class="text-muted">No lists</span>
                                                    <i class="fas fa-pen edit-icon"></i>
                                                </div>
                                            </template>
                                            <div class="cpsd-popover-content">
                                                <div class="current-tags" v-if="subscriber.lists.length > 0">
                                                    <span style="font-size: 12px; font-weight: 600; margin-bottom: 8px; display: block;">Current Lists:</span>
                                                    <div style="display: flex; flex-wrap: wrap; gap: 5px; margin-bottom: 10px;">
                                                        <el-tag v-for="list in subscriber.lists" :key="list.id" closable @close="removeItem('list', list.id)">
                                                            <span v-if="list._removing"><i class="fas fa-spinner fa-spin" style="margin-right: 5px;"></i></span>
                                                            {{ list.name }}
                                                        </el-tag>
                                                    </div>
                                                </div>
                                                <el-divider style="margin: 10px 0;"/>
                                                <div>
                                                    <span style="font-size: 12px; font-weight: 600; display: block; margin-bottom: 8px;">Add to Lists:</span>
                                                    <el-select v-model="addListSelection" multiple filterable placeholder="Select lists to add" style="width: 100%; margin-bottom: 8px;">
                                                        <el-option v-for="list in subscriber.availableLists" :key="'list-' + list.id" :label="list.name" :value="list.id" />
                                                    </el-select>
                                                    <el-button type="primary" size="small" :loading="addingListsLoading" @click="addItemsToSubscriber('list')" style="width: 100%; margin-bottom: 10px;">Add Selected</el-button>
                                                </div>
                                                <el-divider style="margin: 10px 0;"/>
                                                <div>
                                                    <span style="font-size: 12px; font-weight: 600; display: block; margin-bottom: 8px;">Create New List:</span>
                                                    <el-input v-model="newListName" placeholder="List name" size="small" style="margin-bottom: 8px;"/>
                                                    <el-button type="success" size="small" :loading="addingList" @click="addItem('list')" style="width: 100%;"><i class="fas fa-plus"></i> Create & Add</el-button>
                                                </div>
                                            </div>
                                        </el-popover>
                                    </div>

                                    <div class="cpsd-taxonomy-item">
                                        <span class="cpsd-taxonomy-label"><i class="fas fa-tags"></i> Tags</span>
                                        <el-popover placement="bottom" :width="350" trigger="click" @show="loadAvailableTags" :hide-after="0">
                                            <template #reference>
                                                <div class="cpsd-tags-wrap clickable">
                                                    <el-tag v-for="tag in subscriber.tags" :key="tag.id" size="small" effect="dark" style="border: none;" closable @close="removeItem('tag', tag.id)">
                                                        <span v-if="tag._removing" style="display: inline-flex; align-items: center; gap: 5px;">
                                                            <i class="fas fa-spinner fa-spin"></i> {{ tag.name }}
                                                        </span>
                                                        <span v-else>{{ tag.name }}</span>
                                                    </el-tag>
                                                    <span v-if="!subscriber.tags.length" class="text-muted">No tags</span>
                                                    <i class="fas fa-pen edit-icon"></i>
                                                </div>
                                            </template>
                                            <div class="cpsd-popover-content">
                                                <div class="current-tags" v-if="subscriber.tags.length > 0">
                                                    <span style="font-size: 12px; font-weight: 600; margin-bottom: 8px; display: block;">Current Tags:</span>
                                                    <div style="display: flex; flex-wrap: wrap; gap: 5px; margin-bottom: 10px;">
                                                        <el-tag v-for="tag in subscriber.tags" :key="tag.id" closable @close="removeItem('tag', tag.id)" effect="light">
                                                            <span v-if="tag._removing"><i class="fas fa-spinner fa-spin" style="margin-right: 5px;"></i></span>
                                                            {{ tag.name }}
                                                        </el-tag>
                                                    </div>
                                                </div>
                                                <el-divider style="margin: 10px 0;"/>
                                                <div>
                                                    <span style="font-size: 12px; font-weight: 600; display: block; margin-bottom: 8px;">Add Tags:</span>
                                                    <el-select v-model="addTagSelection" multiple filterable placeholder="Select tags to add" style="width: 100%; margin-bottom: 8px;">
                                                        <el-option v-for="tag in subscriber.availableTags" :key="'tag-' + tag.id" :label="tag.name" :value="tag.id" />
                                                    </el-select>
                                                    <el-button type="primary" size="small" :loading="addingTagsLoading" @click="addItemsToSubscriber('tag')" style="width: 100%; margin-bottom: 10px;">Add Selected</el-button>
                                                </div>
                                                <el-divider style="margin: 10px 0;"/>
                                                <div>
                                                    <span style="font-size: 12px; font-weight: 600; display: block; margin-bottom: 8px;">Create New Tag:</span>
                                                    <el-input v-model="newTagName" placeholder="Tag name" size="small" style="margin-bottom: 8px;"/>
                                                    <el-button type="success" size="small" :loading="addingTag" @click="addItem('tag')" style="width: 100%;"><i class="fas fa-plus"></i> Create & Tag</el-button>
                                                </div>
                                            </div>
                                        </el-popover>
                                    </div>
                                </div>
                            </div>

                            <!-- Tabs Section -->
                            <div class="cpsd-card cpsd-tabs-card">
                                <el-tabs v-model="activeTab" type="card" class="cpsd-tabs" @tab-click="handleTabClick">
                                    <el-tab-pane label="Overview" name="overview">
                                        <cpsd-tab-overview :subscriber="subscriber" />
                                    </el-tab-pane>

                                    <el-tab-pane label="CRM" name="crm" :lazy="true">
                                        <cpsd-tab-crm :subscriber-id="subscriber.id" />
                                    </el-tab-pane>

                                    <el-tab-pane label="Companies" name="companies" :lazy="true">
                                        <cpsd-tab-companies :subscriber-id="subscriber.id" />
                                    </el-tab-pane>

                                    <el-tab-pane label="Activity" name="activity" :lazy="true">
                                        <cpsd-tab-activity :subscriber-id="subscriber.id" />
                                    </el-tab-pane>

                                    <el-tab-pane label="Emails & Sequences" name="emails" :lazy="true">
                                        <cpsd-tab-emails :subscriber="subscriber" />
                                    </el-tab-pane>

                                    <el-tab-pane label="Purchases" name="purchases" :lazy="true">
                                        <cpsd-tab-purchases :subscriber-id="subscriber.id" />
                                    </el-tab-pane>

                                    <el-tab-pane label="Notes" name="notes" :lazy="true">
                                        <cpsd-tab-notes :subscriber-id="subscriber.id" />
                                    </el-tab-pane>
                                </el-tabs>
                            </div>
                        </div>

                        <!-- RIGHT 25% AREA: Collapsible Highlights Aside -->
                        <transition name="cpsd-aside-slide">
                            <aside v-show="asideVisible" class="cpsd-aside">
                                <div class="cpsd-aside-inner">
                                    <div class="cpsd-aside-header">
                                        <h3><i class="fas fa-bolt"></i> Highlights</h3>
                                        <el-button link @click="toggleAside" class="cpsd-aside-close"><i class="fas fa-times"></i></el-button>
                                    </div>

                                    <div class="cpsd-aside-body">
                                        <div class="cpsd-highlight-section">
                                            <div class="cpsd-highlight-title"><i class="fas fa-chart-line"></i> Engagement</div>
                                            <div class="cpsd-metrics-group">
                                                <div class="cpsd-metric-badge bg-primary-light">
                                                    <i class="fas fa-paper-plane text-primary"></i>
                                                    <div class="metric-info">
                                                        <span class="value">{{ subscriber.stats?.emails_sent || 0 }}</span>
                                                        <span class="label">Sent</span>
                                                    </div>
                                                </div>
                                                <div class="cpsd-metric-badge bg-success-light">
                                                    <i class="fas fa-envelope-open text-success"></i>
                                                    <div class="metric-info">
                                                        <span class="value">{{ subscriber.stats?.opens || 0 }}</span>
                                                        <span class="label">Opens</span>
                                                    </div>
                                                </div>
                                                <div class="cpsd-metric-badge bg-warning-light">
                                                    <i class="fas fa-mouse-pointer text-warning"></i>
                                                    <div class="metric-info">
                                                        <span class="value">{{ subscriber.stats?.clicks || 0 }}</span>
                                                        <span class="label">Clicks</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="cpsd-highlight-section">
                                            <div class="cpsd-highlight-title">
                                                <i class="fas fa-funnel-dollar"></i> CRM Status
                                                <el-button link type="primary" size="small" @click="activeTab = 'crm'" style="margin-left: auto;">View</el-button>
                                            </div>
                                            <div class="cpsd-quick-info">
                                                <div class="cpsd-qi-row"><span>Lifecycle</span><el-tag size="small" effect="plain">{{ formatText(subscriber.crm_data?.lifecycle_stage) }}</el-tag></div>
                                                <div class="cpsd-qi-row"><span>Lead Status</span><el-tag size="small" :type="leadStatusType(subscriber.crm_data?.lead_status)">{{ formatText(subscriber.crm_data?.lead_status) }}</el-tag></div>
                                                <div class="cpsd-qi-row"><span>Deal Value</span><span>{{ formatCurrency(subscriber.crm_data?.potential_revenue) }}</span></div>
                                                <div class="cpsd-qi-row"><span>Next Action</span><span>{{ subscriber.crm_data?.next_action || '-' }}</span></div>
                                            </div>
                                        </div>


                                        <div class="cpsd-highlight-section cpsd-notes-aside-section">
                                            <div class="cpsd-highlight-title">
                                                <i class="fas fa-sticky-note"></i> Recent Notes
                                            </div>

                                            <div v-if="subscriber?.latest_notes?.length" class="cpsd-notes-stack">
                                                <div
                                                    v-for="note in subscriber.latest_notes.slice(0, 10)"
                                                    :key="note.id"
                                                    class="cpsd-note-compact"
                                                    :class="{ 'cpsd-note-pinned': note.is_pinned }"
                                                >
                                                    <div class="cpsd-note-header">
                                                        <span v-if="note.is_pinned" class="cpsd-note-pin">
                                                            <i class="fas fa-thumbtack"></i>
                                                        </span>
                                                        <span class="cpsd-note-type">{{ formatText(note.note_type) }}</span>
                                                        <span class="cpsd-note-date">{{ formatDate(note.created_at, true) }}</span>
                                                    </div>

                                                    <div class="cpsd-note-title">
                                                        {{ note.note_title || 'Untitled note' }}
                                                    </div>

                                                    <div class="cpsd-note-body">
                                                        {{ note.note_excerpt || note.note_content || 'No preview available' }}
                                                    </div>
                                                </div>
                                            </div>

                                            <div v-else class="cpsd-note-empty">
                                                <i class="fas fa-notes-medical"></i>
                                                <span>No recent notes</span>
                                            </div>
                                        </div>


                                    </div>
                                </div>
                            </aside>
                        </transition>
                    </div>

                    <div v-else class="cpsd-empty-state">
                        <i class="fas fa-user-slash"></i>
                        <h3>No subscriber found</h3>
                    </div>
                </div>
            `,

            components: {
                CpsdTabOverview,
                CpsdTabCrm,
                CpsdTabCompanies,
                CpsdTabActivity,
                CpsdTabEmails,
                CpsdTabPurchases,
                CpsdTabNotes,
                CpsdSendEmailModal
            },

            props: {
                subscriberId: Number
            },

            emits: ['back'],

            setup(props, { emit }) {
                const loading = ref(false);
                const error = ref('');
                const subscriber = ref(null);
                const activeTab = ref('overview');
                const asideVisible = ref(true);

                const sendingDoubleOptin = ref(false);
                const editForm = ref({ status: '', contact_type: '' });
                const savingStatus = ref(false);
                const savingType = ref(false);

                // const sendingDoubleOptin = ref(false);
                const showSendEmailModal = ref(false);

                // Lists & Tags
                const addListSelection = ref([]);
                const addTagSelection = ref([]);
                const newListName = ref('');
                const newTagName = ref('');
                const newTagColor = ref('#0ea5e9');
                const addingList = ref(false);
                const addingTag = ref(false);
                const loadingListsDropdown = ref(false);
                const loadingTagsDropdown = ref(false);
                const addingListsLoading = ref(false);
                const addingTagsLoading = ref(false);

                // Gravatar
                // const gravatarEnabled = ref(window.ccspmailer_admin?.gravatar_enabled ?? true);

                const gravatarEnabled = false; // Disable gravatar for now, as it may not be needed in the future.

                const toggleAside = () => { asideVisible.value = !asideVisible.value; };

                // const refreshSubscriber = () => {
                //     fetchSubscriberDetails();
                //     if (showRealData.value) loadSubscriberStats();
                // };

                const refreshSubscriber = async () => {
                    await fetchSubscriberDetails();
                    await loadSubscriberStats();
                };

                const md5 = (string) => {
                    function md5cycle(x, k) { var a = x[0], b = x[1], c = x[2], d = x[3]; a = ff(a, b, c, d, k[0], 7, -680876936); d = ff(d, a, b, c, k[1], 12, -389564586); c = ff(c, d, a, b, k[2], 17, 606105819); b = ff(b, c, d, a, k[3], 22, -1044525330); a = ff(a, b, c, d, k[4], 7, -176418897); d = ff(d, a, b, c, k[5], 12, 1200080426); c = ff(c, d, a, b, k[6], 17, -1473231341); b = ff(b, c, d, a, k[7], 22, -45705983); a = ff(a, b, c, d, k[8], 7, 1770035416); d = ff(d, a, b, c, k[9], 12, -1958414417); c = ff(c, d, a, b, k[10], 17, -42063); b = ff(b, c, d, a, k[11], 22, -1990404162); a = ff(a, b, c, d, k[12], 7, 1804603682); d = ff(d, a, b, c, k[13], 12, -40341101); c = ff(c, d, a, b, k[14], 17, -1502002290); b = ff(b, c, d, a, k[15], 22, 1236535329); a = gg(a, b, c, d, k[1], 5, -165796510); d = gg(d, a, b, c, k[6], 9, -1069501632); c = gg(c, d, a, b, k[11], 14, 643717713); b = gg(b, c, d, a, k[0], 20, -373897302); a = gg(a, b, c, d, k[5], 5, -701558691); d = gg(d, a, b, c, k[10], 9, 38016083); c = gg(c, d, a, b, k[15], 14, -660478335); b = gg(b, c, d, a, k[4], 20, -405537848); a = gg(a, b, c, d, k[9], 5, 568446438); d = gg(d, a, b, c, k[14], 9, -1019803690); c = gg(c, d, a, b, k[3], 14, -187363961); b = gg(b, c, d, a, k[8], 20, 1163531501); a = gg(a, b, c, d, k[13], 5, -1444681467); d = gg(d, a, b, c, k[2], 9, -51403784); c = gg(c, d, a, b, k[7], 14, 1735328473); b = gg(b, c, d, a, k[12], 20, -1926607734); a = hh(a, b, c, d, k[5], 4, -378558); d = hh(d, a, b, c, k[8], 11, -2022574463); c = hh(c, d, a, b, k[11], 16, 1839030562); b = hh(b, c, d, a, k[14], 23, -35309556); a = hh(a, b, c, d, k[1], 4, -1530992060); d = hh(d, a, b, c, k[4], 11, 1272893353); c = hh(c, d, a, b, k[7], 16, -155497632); b = hh(b, c, d, a, k[10], 23, -1094730640); a = hh(a, b, c, d, k[13], 4, 681279174); d = hh(d, a, b, c, k[0], 11, -358537222); c = hh(c, d, a, b, k[3], 16, -722521979); b = hh(b, c, d, a, k[6], 23, 76029189); a = hh(a, b, c, d, k[9], 4, -640364487); d = hh(d, a, b, c, k[12], 11, -421815835); c = hh(c, d, a, b, k[15], 16, 530742520); b = hh(b, c, d, a, k[2], 23, -995338651); a = ii(a, b, c, d, k[0], 6, -198630844); d = ii(d, a, b, c, k[7], 10, 1126891415); c = ii(c, d, a, b, k[14], 15, -1416354905); b = ii(b, c, d, a, k[5], 21, -57434055); a = ii(a, b, c, d, k[12], 6, 1700485571); d = ii(d, a, b, c, k[3], 10, -1894986606); c = ii(c, d, a, b, k[10], 15, -1051523); b = ii(b, c, d, a, k[1], 21, -2054922799); a = ii(a, b, c, d, k[8], 6, 1873313359); d = ii(d, a, b, c, k[15], 10, -30611744); c = ii(c, d, a, b, k[6], 15, -1560198380); b = ii(b, c, d, a, k[13], 21, 1309151649); a = ii(a, b, c, d, k[4], 6, -145523070); d = ii(d, a, b, c, k[11], 10, -1120210379); c = ii(c, d, a, b, k[2], 15, 718787259); b = ii(b, c, d, a, k[9], 21, -343485551); x[0] = add32(a, x[0]); x[1] = add32(b, x[1]); x[2] = add32(c, x[2]); x[3] = add32(d, x[3]); } function cmn(q, a, b, x, s, t) { a = add32(add32(a, q), add32(x, t)); return add32((a << s) | (a >>> (32 - s)), b); } function ff(a, b, c, d, x, s, t) { return cmn((b & c) | ((~b) & d), a, b, x, s, t); } function gg(a, b, c, d, x, s, t) { return cmn((b & d) | (c & (~d)), a, b, x, s, t); } function hh(a, b, c, d, x, s, t) { return cmn(b ^ c ^ d, a, b, x, s, t); } function ii(a, b, c, d, x, s, t) { return cmn(c ^ (b | (~d)), a, b, x, s, t); } function md51(s) { var n = s.length, state = [1732584193, -271733879, -1732584194, 271733878], i; for (i = 64; i <= s.length; i += 64) { md5cycle(state, md5blk(s.substring(i - 64, i))); } s = s.substring(i - 64); var tail = [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]; for (i = 0; i < s.length; i++) tail[i >> 2] |= s.charCodeAt(i) << ((i % 4) << 3); tail[i >> 2] |= 0x80 << ((i % 4) << 3); if (i > 55) { md5cycle(state, tail); for (i = 0; i < 16; i++) tail[i] = 0; } tail[14] = n * 8; md5cycle(state, tail); return state; } function md5blk(s) { var md5blks = [], i; for (i = 0; i < 64; i += 4) { md5blks[i >> 2] = s.charCodeAt(i) + (s.charCodeAt(i + 1) << 8) + (s.charCodeAt(i + 2) << 16) + (s.charCodeAt(i + 3) << 24); } return md5blks; } var hex_chr = '0123456789abcdef'.split(''); function rhex(n) { var s = '', j = 0; for (; j < 4; j++) s += hex_chr[(n >> (j * 8 + 4)) & 0x0F] + hex_chr[(n >> (j * 8)) & 0x0F]; return s; } function hex(x) { for (var i = 0; i < x.length; i++) x[i] = rhex(x[i]); return x.join(''); } function md5(s) { return hex(md51(s)); } function add32(a, b) { return (a + b) & 0xFFFFFFFF; } return md5(string);
                };

                const avatarUrl = computed(() => {
                    if (!subscriber.value || !subscriber.value.email) return '';
                    const hash = md5(subscriber.value.email.trim().toLowerCase());
                    return `https://www.gravatar.com/avatar/${hash}?s=120&d=mp`;
                });


                // new avatar upload and save start 08 july 2026 


                const tempAvatarUrl = ref('');
                const savingAvatar = ref(false);

                // Prefer DB avatar if present, else gravatar (if enabled), else empty
                const dbAvatarOrImage = computed(() => {
                    if (subscriber.value && subscriber.value.avatar_url) return subscriber.value.avatar_url;
                    if (gravatarEnabled && subscriber.value && subscriber.value.email) {
                        const hash = md5(subscriber.value.email.trim().toLowerCase());
                        return `https://www.gravatar.com/avatar/${hash}?s=120&d=mp`;
                    }
                    return '';
                });

                // Called by popover show to seed input
                const initAvatarEdit = () => {
                    tempAvatarUrl.value = (subscriber.value && subscriber.value.avatar_url) ? subscriber.value.avatar_url : '';
                };

                // Save to DB via admin AJAX
                const saveSubscriberAvatar = async () => {
                    if (!subscriber.value || !subscriber.value.id) return;
                    if (!tempAvatarUrl.value || tempAvatarUrl.value.trim() === '') {
                        ElNotification({ title: 'Error', message: 'Please enter an image URL', type: 'error' });
                        return;
                    }
                    savingAvatar.value = true;
                    try {
                        const body = new URLSearchParams({
                            action: 'ccspmailer_admin_action',
                            admin_action: 'save_subscriber_avatar',
                            nonce: ccspmailer_admin.nonce,
                            subscriber_id: subscriber.value.id,
                            avatar_url: tempAvatarUrl.value.trim()
                        });
                        const resp = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', { method: 'POST', body });
                        const data = await resp.json();
                        if (data.success) {
                            // Update local subscriber object
                            subscriber.value.avatar_url = data.data.avatar_url || tempAvatarUrl.value.trim();
                            // update reactive reference so template reflects change
                            subscriber.value = { ...subscriber.value };
                            ElNotification({ title: 'Success', message: 'Avatar updated', type: 'success' });
                        } else {
                            ElNotification({ title: 'Error', message: data.data || 'Failed to update avatar', type: 'error' });
                        }
                    } catch (e) {
                        ElNotification({ title: 'Error', message: 'Failed to update avatar', type: 'error' });
                    } finally {
                        savingAvatar.value = false;
                    }
                };

                // new avatar upload and save end 08 july 2026

                const getInitials = (name) => {
                    if (!name) return 'NA';
                    const parts = name.trim().split(/\s+/);
                    if (parts.length >= 2) {
                        return (parts[0][0] + parts[1][0]).toUpperCase();
                    } else if (parts.length === 1) {
                        return parts[0].substring(0, 2).toUpperCase();
                    }
                    return 'NA';
                };

                const sanitize_title = (title) => title.toLowerCase().replace(/[^\w\s-]/g, '').replace(/\s+/g, '-').replace(/-+/g, '-');

                // const fetchSubscriberDetails = async () => {
                //     if (!props.subscriberId) return;
                //     loading.value = true;
                //     error.value = '';
                //     try {
                //         const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                //             method: 'POST',
                //             body: new URLSearchParams({
                //                 action: 'ccspmailer_admin_action',
                //                 admin_action: 'get_subscriber_vue',
                //                 subscriber_id: props.subscriberId,
                //                 nonce: ccspmailer_admin.nonce
                //             })
                //         });
                //         const data = await response.json();
                //         if (data.success) {
                //             subscriber.value = data.data;
                //             editForm.value.status = subscriber.value.status;
                //             editForm.value.contact_type = subscriber.value.contact_type;
                //         } else {
                //             error.value = data.data || 'Failed to load subscriber details.';
                //             ElNotification({ title: 'Error', message: error.value, type: 'error', duration: 3000, position: 'bottom-right' });
                //         }
                //     } catch (err) {
                //         error.value = err.message || 'Unexpected error loading subscriber.';
                //         ElNotification({ title: 'Error', message: 'Failed to load subscriber data. Please try again.', type: 'error', duration: 3000, position: 'bottom-right' });
                //     } finally {
                //         loading.value = false;
                //     }
                // };


                const fetchSubscriberDetails = async () => {
                    if (!props.subscriberId) return;
                    loading.value = true;
                    error.value = '';
                    try {
                        const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                            method: 'POST',
                            body: new URLSearchParams({
                                action: 'ccspmailer_admin_action',
                                admin_action: 'get_subscriber_vue',
                                subscriber_id: props.subscriberId,
                                nonce: ccspmailer_admin.nonce
                            })
                        });
                        const data = await response.json();

                        if (data.success) {
                            subscriber.value = data.data;

                            // ensure CRM summary is always present for the highlight section
                            subscriber.value.crm_data = subscriber.value.crm_data || {
                                lifecycle_stage: 'lead',
                                lead_status: 'new',
                                potential_revenue: 0,
                                next_action: null,
                                crm_status: 'active'
                            };

                            editForm.value.status = subscriber.value.status;
                            editForm.value.contact_type = subscriber.value.contact_type;
                        } else {
                            error.value = data.data || 'Failed to load subscriber details.';
                            ElNotification({ title: 'Error', message: error.value, type: 'error', duration: 3000, position: 'bottom-right' });
                        }
                    } catch (err) {
                        error.value = err.message || 'Unexpected error loading subscriber.';
                        ElNotification({ title: 'Error', message: 'Failed to load subscriber data. Please try again.', type: 'error', duration: 3000, position: 'bottom-right' });
                    } finally {
                        loading.value = false;
                    }
                };


                const loadSubscriberStats = async () => {
                    if (!subscriber.value) return;
                    try {
                        const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                            method: 'POST',
                            body: new URLSearchParams({
                                action: 'ccspmailer_admin_action',
                                admin_action: 'get_subscriber_stats',
                                nonce: ccspmailer_admin.nonce,
                                subscriber_id: subscriber.value.id
                            })
                        });
                        const data = await response.json();
                        if (data.success) {
                            subscriber.value.stats = {
                                emails_sent: data.data.emails_sent || 0,
                                opens: data.data.opens || 0,
                                clicks: data.data.clicks || 0
                            };
                        }
                    } catch (e) {
                        console.error('Error loading stats:', e);
                    }
                };

                const handleTabClick = (tab) => {
                    // All loading is handled internally by components on mount
                };

                const saveField = async (field) => {
                    const loadingRef = field === 'status' ? savingStatus : savingType;
                    loadingRef.value = true;
                    try {
                        const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                            method: 'POST',
                            body: new URLSearchParams({
                                action: 'ccspmailer_admin_action',
                                admin_action: field === 'status' ? 'update_subscriber_status_subsdetaildrawer' : 'update_subscriber_contact_type_subsdetaildrawer',
                                nonce: ccspmailer_admin.nonce,
                                subscriber_id: subscriber.value.id,
                                [field]: editForm.value[field]
                            })
                        });
                        const data = await response.json();
                        if (data.success) {
                            subscriber.value[field] = editForm.value[field];
                            if (field === 'status' && data.data.tokens) {
                                subscriber.value.subscribe_token = data.data.tokens.subscribe_token || '';
                                subscriber.value.unsubscribe_token = data.data.tokens.unsubscribe_token || '';
                                subscriber.value.manage_preferences_token = data.data.tokens.manage_preferences_token || '';
                            }
                            subscriber.value = { ...subscriber.value };
                            ElNotification({ title: 'Success', message: field === 'status' ? 'Status updated successfully' : 'Contact type updated successfully', type: 'success', duration: 3000, position: 'bottom-right' });
                        } else {
                            ElNotification({ title: 'Error', message: data.data || 'Failed to update', type: 'error', duration: 3000, position: 'bottom-right' });
                        }
                    } catch (e) {
                        ElNotification({ title: 'Error', message: 'An error occurred while updating', type: 'error', duration: 3000, position: 'bottom-right' });
                    } finally {
                        loadingRef.value = false;
                    }
                };

                const addItem = async (type) => {
                    const loadingRef = type === 'list' ? addingList : addingTag;
                    const nameRef = type === 'list' ? newListName : newTagName;
                    if (!nameRef.value.trim()) {
                        ElNotification({ title: 'Error', message: type === 'list' ? 'Please enter a list name' : 'Please enter a tag name', type: 'error', duration: 3000, position: 'bottom-right' });
                        return;
                    }
                    loadingRef.value = true;
                    try {
                        const actionName = type === 'list' ? 'create_list_add_subscriber_page' : 'create_tag_add_subscriber_page';
                        const body = new URLSearchParams({
                            action: 'ccspmailer_admin_action',
                            admin_action: actionName,
                            nonce: ccspmailer_admin.nonce,
                            subscriber_id: subscriber.value.id
                        });
                        if (type === 'list') body.append('list_name', newListName.value);
                        else { body.append('tag_name', newTagName.value); body.append('tag_color', newTagColor.value || '#0ea5e9'); }
                        const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', { method: 'POST', body });
                        const data = await response.json();
                        if (data.success) {
                            ElNotification({ title: 'Success', message: data.data.message, type: 'success', duration: 3000, position: 'bottom-right' });
                            if (type === 'list') {
                                subscriber.value.lists.push({ id: data.data.list_id, name: data.data.list_name, slug: sanitize_title(data.data.list_name) + '-' + Date.now() });
                                newListName.value = '';
                                subscriber.value.all_lists.push({ id: data.data.list_id, name: data.data.list_name, slug: sanitize_title(data.data.list_name) + '-' + Date.now() });
                            } else {
                                subscriber.value.tags.push({ id: data.data.tag_id, name: data.data.tag_name, color: data.data.tag_color });
                                newTagName.value = '';
                                newTagColor.value = '#0ea5e9';
                                subscriber.value.all_tags.push({ id: data.data.tag_id, name: data.data.tag_name, color: data.data.tag_color });
                            }
                        } else {
                            ElNotification({ title: 'Error', message: data.data || 'Failed to create ' + type, type: 'error', duration: 3000, position: 'bottom-right' });
                        }
                    } catch (e) {
                        ElNotification({ title: 'Error', message: 'Failed to create ' + type, type: 'error', duration: 3000, position: 'bottom-right' });
                    } finally {
                        loadingRef.value = false;
                    }
                };

                const removeItem = async (type, id) => {
                    const actionName = type === 'list' ? 'remove_subscriber_from_list_page' : 'remove_subscriber_from_tag_page';
                    const paramName = type === 'list' ? 'list_id' : 'tag_id';
                    const itemList = type === 'list' ? subscriber.value.lists : subscriber.value.tags;
                    const itemIndex = itemList.findIndex(item => item.id === id);
                    if (itemIndex !== -1) itemList[itemIndex]._removing = true;
                    try {
                        const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                            method: 'POST',
                            body: new URLSearchParams({
                                action: 'ccspmailer_admin_action',
                                admin_action: actionName,
                                nonce: ccspmailer_admin.nonce,
                                subscriber_id: subscriber.value.id,
                                [paramName]: id
                            })
                        });
                        const data = await response.json();
                        if (data.success) {
                            if (type === 'list') subscriber.value.lists = subscriber.value.lists.filter(l => l.id !== id);
                            else subscriber.value.tags = subscriber.value.tags.filter(t => t.id !== id);
                            ElNotification({ title: 'Success', message: type === 'list' ? 'Subscriber removed from list' : 'Tag removed from subscriber', type: 'success', duration: 3000, position: 'bottom-right' });
                        } else {
                            if (itemIndex !== -1) itemList[itemIndex]._removing = false;
                            ElNotification({ title: 'Error', message: data.data || 'Failed to remove ' + type, type: 'error', duration: 3000, position: 'bottom-right' });
                        }
                    } catch (e) {
                        if (itemIndex !== -1) itemList[itemIndex]._removing = false;
                    }
                };

                const loadAvailableLists = async () => { loadingListsDropdown.value = false; };
                const loadAvailableTags = async () => { loadingTagsDropdown.value = false; };

                const addItemsToSubscriber = async (type) => {
                    const selectionRef = type === 'list' ? addListSelection : addTagSelection;
                    const loadingRef = type === 'list' ? addingListsLoading : addingTagsLoading;
                    if (selectionRef.value.length === 0) {
                        ElNotification({ title: 'Error', message: 'Please select at least one ' + type, type: 'error', duration: 3000, position: 'bottom-right' });
                        return;
                    }
                    const actionName = type === 'list' ? 'add_subscriber_to_lists_page' : 'add_subscriber_to_tags_page';
                    const paramName = type === 'list' ? 'list_ids' : 'tag_ids';
                    const currentIds = type === 'list' ? subscriber.value.lists.map(l => l.id) : subscriber.value.tags.map(t => t.id);
                    const hasDuplicates = selectionRef.value.some(id => currentIds.includes(id));
                    if (hasDuplicates) {
                        const uniqueIds = selectionRef.value.filter(id => !currentIds.includes(id));
                        if (uniqueIds.length === 0) return;
                        selectionRef.value = uniqueIds;
                    }
                    loadingRef.value = true;
                    try {
                        const body = new URLSearchParams({
                            action: 'ccspmailer_admin_action',
                            admin_action: actionName,
                            nonce: ccspmailer_admin.nonce,
                            subscriber_id: subscriber.value.id
                        });
                        selectionRef.value.forEach(id => body.append(paramName + '[]', id));
                        const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', { method: 'POST', body });
                        const data = await response.json();
                        if (data.success) {
                            ElNotification({ title: 'Success', message: data.data.message, type: 'success', duration: 3000, position: 'bottom-right' });
                            await fetchSubscriberDetails();
                            selectionRef.value = [];
                        } else {
                            ElNotification({ title: 'Error', message: data.data || 'Failed to add ' + type, type: 'error', duration: 3000, position: 'bottom-right' });
                        }
                    } catch (e) {
                        ElNotification({ title: 'Error', message: 'An error occurred while adding ' + type, type: 'error', duration: 3000, position: 'bottom-right' });
                    } finally {
                        loadingRef.value = false;
                    }
                };

                const handleSendDoubleOptin = async () => {
                    if (!subscriber.value || subscriber.value.status !== 'pending') return;
                    try {
                        await ElMessageBox.confirm('Send a confirmation email again to this pending subscriber?', 'Send Double Opt-in Email', { confirmButtonText: 'Send', cancelButtonText: 'Cancel', type: 'warning' });
                    } catch (err) { return; }
                    sendingDoubleOptin.value = true;
                    try {
                        const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                            method: 'POST',
                            body: new URLSearchParams({
                                action: 'ccspmailer_admin_action',
                                admin_action: 'send_double_optin_confirmation_email',
                                nonce: ccspmailer_admin.nonce,
                                subscriber_id: subscriber.value.id
                            })
                        });
                        const data = await response.json();
                        if (data.success) {
                            ElNotification({ title: 'Success', message: data.data?.message || 'Confirmation email sent.', type: 'success', duration: 3000, position: 'bottom-right' });
                            await fetchSubscriberDetails();
                        } else {
                            ElNotification({ title: 'Error', message: data.data || 'Failed to send confirmation email.', type: 'error', duration: 4000, position: 'bottom-right' });
                        }
                    } catch (e) {
                        ElNotification({ title: 'Error', message: 'Failed to send confirmation email.', type: 'error', duration: 4000, position: 'bottom-right' });
                    } finally {
                        sendingDoubleOptin.value = false;
                    }
                };

                // Helpers needed in main template
                const statusType = (status) => ({ subscribed: 'success', active: 'success', unsubscribed: 'danger', complained: 'danger', pending: 'warning', bounced: 'info' }[status] || 'info');
                const statusIcon = (status) => ({ subscribed: 'fas fa-check-circle', active: 'fas fa-check-circle', unsubscribed: 'fas fa-times-circle', complained: 'fas fa-exclamation-circle', pending: 'fas fa-hourglass-half', bounced: 'fas fa-redo' }[status]);
                const formatText = (text) => text ? text.charAt(0).toUpperCase() + text.slice(1) : '-';
                const getWpEditLink = (id) => `user-edit.php?user_id=${id}`;
                const copyToClipboard = (text) => {
                    navigator.clipboard.writeText(text);
                    ElNotification({ title: 'Copied', message: text, type: 'success', duration: 1500 });
                };
                const formatCurrency = (val) => '$' + parseFloat(val || 0).toFixed(2);
                const leadStatusType = (status) => ({ new: 'info', contacted: 'primary', qualified: 'warning', negotiation: 'success', won: 'success', lost: 'danger' }[status] || 'info');

                watch(() => props.subscriberId, (newVal) => {
                    if (newVal) {
                        fetchSubscriberDetails();
                    }
                });

                onMounted(() => {
                    if (props.subscriberId) {
                        fetchSubscriberDetails();
                    }
                });

                // const formatText = (text) => text ? text.charAt(0).toUpperCase() + text.slice(1) : '-';

                // const formatCurrency = (val) => {
                //     return '$' + parseFloat(val || 0).toLocaleString('en-US', {
                //         minimumFractionDigits: 2,
                //         maximumFractionDigits: 2
                //     });
                // };

                const formatDate = (value, includeTime = false) => {
                    if (!value) return '-';
                    const d = new Date(value);
                    if (isNaN(d.getTime())) return value;

                    const opts = { year: 'numeric', month: 'short', day: 'numeric' };
                    if (includeTime) {
                        opts.hour = '2-digit';
                        opts.minute = '2-digit';
                    }

                    return d.toLocaleDateString('en-US', opts);
                };

                return {
                    loading, error, subscriber, activeTab, asideVisible, toggleAside, refreshSubscriber,
                    editForm, savingStatus, savingType, saveField,
                    newListName, newTagName, newTagColor, addingList, addingTag, addItem, removeItem,
                    handleTabClick, 
                    statusType, statusIcon, formatText, getWpEditLink, copyToClipboard, formatCurrency, leadStatusType,
                    sendingDoubleOptin, handleSendDoubleOptin,
                    addListSelection, addTagSelection,
                    loadingListsDropdown, loadingTagsDropdown,
                    loadAvailableLists, loadAvailableTags, addItemsToSubscriber,
                    addingListsLoading, addingTagsLoading,
                    fetchSubscriberDetails, 
                    gravatarEnabled, avatarUrl, getInitials,
                    tempAvatarUrl, savingAvatar, initAvatarEdit, saveSubscriberAvatar, dbAvatarOrImage,

                    showSendEmailModal,
                        formatText,
                        formatCurrency,
                        formatDate,

                };
            }
        };


        /**
         * END View Subscriber Details Page 

        
/**
 * ============================================================
 * REVAMPED SUBSCRIBERS MANAGER COMPONENT
 * ============================================================
 * Uses sbsmn- CSS prefix to avoid conflicts.
 * Uses subs_maintbl AJAX action suffix in backend.
 *
 * Features:
 * - Debounced search (400ms)
 * - New filters: country, language, engagement level, WhatsApp status
 * - Robust pagination with jumper (go to page)
 * - Separate Location column with country flag emoji
 * - Visually pleasant Name column
 * - Larger tooltips for detailed info
 * - Export All confirmation dialog
 * - Engagement score visual bar
 * - WhatsApp status column
 * - Reset filters button
 * ============================================================
 */

/**
 * ============================================================
 * REVAMPED SUBSCRIBERS MANAGER COMPONENT (v2)
 * ============================================================
 * Uses sbsmn- CSS prefix to avoid conflicts.
 * Uses subs_maintbl AJAX action suffix in backend.
 *
 * Features:
 * - Debounced search (400ms)
 * - Filters: country, language, engagement level, company (WhatsApp removed)
 * - Robust pagination with jumper (go to page)
 * - Location column showing BOTH subscriber location AND analytics location
 *   with country flag emojis + short form inline, detailed in tooltip
 * - Engagement ring around avatar (like LinkedIn open-to-work/hiring badges)
 *   color-coded by engagement level
 * - WP role badges (admin, author, etc.) shown when available
 * - Notes indicator with latest note preview on hover (truncated server-side)
 * - Company column with lightweight join (only name + logo)
 * - Beautiful profile card Name column, easy to scan
 * - Export All confirmation dialog
 * - Reset Filters button
 * ============================================================
 */

const SubscribersManager = {
    template: `
        <div class="sbsmn-subscribers-manager-wrapper">

            <div v-if="showSubscriberDetailPage">
                <SubscriberDetailsPage
                    :subscriber-id="selectedSubscriberId"
                    @back="handleBackToList"
                />
            </div>

            <div v-else>

                <!-- HEADER -->
                <div class="sbsmn-subscribers-header">
                    <div class="sbsmn-subscribers-header-left">
                        <h1 class="sbsmn-subscribers-page-title">
                            <i class="fas fa-users"></i>
                            Subscribers
                        </h1>
                        <p class="sbsmn-subscribers-page-subtitle">Manage all your email subscribers and contacts</p>
                    </div>
                    <el-button type="primary" @click="handleAddSubscriber" class="sbsmn-header-add-btn">
                        <i class="fas fa-user-plus"></i> Add Subscriber
                    </el-button>
                </div>

                <!-- STATS CARDS -->
                <el-row :gutter="16" class="sbsmn-stats-row">
                    <el-col :xs="24" :sm="12" :md="6" v-for="card in statsCards" :key="card.title">
                        <el-card shadow="hover" class="sbsmn-stat-card">
                            <div class="sbsmn-stat-content">
                                <div class="sbsmn-stat-icon" :style="{ backgroundColor: card.bgColor, color: card.color }">
                                    <i :class="card.icon"></i>
                                </div>
                                <div class="sbsmn-stat-info">
                                    <div class="sbsmn-stat-label">{{ card.title }}</div>
                                    <div class="sbsmn-stat-description">{{ card.description }}</div>
                                    <div class="sbsmn-stat-value">{{ card.value }}</div>
                                </div>
                            </div>
                        </el-card>
                    </el-col>
                </el-row>

                <!-- TOOLBAR -->
                <div class="sbsmn-subscribers-toolbar">
                    <div class="sbsmn-subscribers-toolbar-left">

                        <!-- Row 1 : Search + Date Range -->
                        <div class="sbsmn-subscribers-toolbar-row">
                            <el-input
                                v-model="searchQuery"
                                placeholder="Search by email, name, phone, city, or country..."
                                clearable
                                @input="handleSearchDebounced"
                                @clear="handleSearchDebounced"
                                style="width: 380px;"
                            >
                                <template #prefix>
                                    <i class="fas fa-search"></i>
                                </template>
                            </el-input>
                            <el-date-picker
                                v-model="filterDateRange"
                                type="daterange"
                                range-separator="-"
                                start-placeholder="Subscribed from"
                                end-placeholder="Subscribed to"
                                :shortcuts="dateShortcuts"
                                @change="handleFilterChange"
                                style="width: 260px; margin-left: 8px;"
                            ></el-date-picker>
                        </div>

                        <!-- Row 2 : Filters -->
                        <div class="sbsmn-subscribers-toolbar-row">
                            <el-select
                                v-model="filterStatus"
                                placeholder="Status"
                                clearable
                                @change="handleFilterChange"
                                style="width: 130px;"
                            >
                                <el-option label="All Status" value=""></el-option>
                                <el-option label="Active" value="active"></el-option>
                                <el-option label="Pending" value="pending"></el-option>
                                <el-option label="Unsubscribed" value="unsubscribed"></el-option>
                                <el-option label="Bounced" value="bounced"></el-option>
                                <el-option label="Complained" value="complained"></el-option>
                            </el-select>

                            <el-select
                                v-model="filterContactType"
                                placeholder="Contact Type"
                                clearable
                                @change="handleFilterChange"
                                style="width: 160px; margin-left: 8px;"
                            >
                                <el-option label="All Contact Types" value=""></el-option>
                                <el-option label="Subscriber" value="subscriber"></el-option>
                                <el-option label="Customer" value="customer"></el-option>
                                <el-option label="Lead" value="lead"></el-option>
                            </el-select>

                            <el-select
                                v-model="filterList"
                                placeholder="List"
                                clearable
                                @change="handleFilterChange"
                                style="width: 140px; margin-left: 8px;"
                            >
                                <el-option label="All Lists" value=""></el-option>
                                <el-option
                                    v-for="list in availableLists"
                                    :key="list.id"
                                    :label="list.name"
                                    :value="list.id"
                                ></el-option>
                            </el-select>

                            <el-select
                                v-model="filterTag"
                                placeholder="Tag"
                                clearable
                                @change="handleFilterChange"
                                style="width: 140px; margin-left: 8px;"
                            >
                                <el-option label="All Tags" value=""></el-option>
                                <el-option
                                    v-for="tag in availableTags"
                                    :key="tag.id"
                                    :label="tag.name"
                                    :value="tag.id"
                                ></el-option>
                            </el-select>
                        </div>

                        <!-- Row 3 : NEW Filters (Country, Language, Engagement, Company) + Reset -->
                        <div class="sbsmn-subscribers-toolbar-row">
                            <el-select
                                v-model="filterCountry"
                                placeholder="Country"
                                clearable
                                filterable
                                @change="handleFilterChange"
                                style="width: 180px;"
                            >
                                <el-option label="All Countries" value=""></el-option>
                                <el-option
                                    v-for="country in availableCountries"
                                    :key="country.code"
                                    :label="getCountryFlag(country.code) + ' ' + country.name"
                                    :value="country.code"
                                ></el-option>
                            </el-select>

                            <el-select
                                v-model="filterLanguage"
                                placeholder="Language"
                                clearable
                                filterable
                                @change="handleFilterChange"
                                style="width: 150px; margin-left: 8px;"
                            >
                                <el-option label="All Languages" value=""></el-option>
                                <el-option
                                    v-for="lang in availableLanguages"
                                    :key="lang.code"
                                    :label="lang.name"
                                    :value="lang.code"
                                ></el-option>
                            </el-select>

                            <el-select
                                v-model="filterEngagementLevel"
                                placeholder="Engagement"
                                clearable
                                @change="handleFilterChange"
                                style="width: 200px; margin-left: 8px;"
                            >
                                <el-option label="All Engagement Levels" value=""></el-option>
                                <el-option
                                    v-for="level in engagementLevels"
                                    :key="level.value"
                                    :label="level.label"
                                    :value="level.value"
                                ></el-option>
                            </el-select>

                            <el-select
                                v-model="filterCompany"
                                placeholder="Company"
                                clearable
                                filterable
                                @change="handleFilterChange"
                                style="width: 200px; margin-left: 8px;"
                            >
                                <el-option label="All Companies" value=""></el-option>
                                <el-option
                                    v-for="comp in availableCompanies"
                                    :key="comp.id"
                                    :label="comp.name"
                                    :value="comp.id"
                                ></el-option>
                            </el-select>

                            <el-button
                                @click="resetAllFilters"
                                type="text"
                                style="margin-left: 12px;"
                                title="Reset all filters"
                            >
                                <i class="fas fa-undo"></i> Reset Filters
                            </el-button>
                        </div>

                    </div>

                    <div class="sbsmn-subscribers-toolbar-right">

                        <div class="sbsmn-subscribers-toolbar-row">
                            <el-button
                                type="primary"
                                :loading="refreshing"
                                @click="handleRefresh"
                                title="Refresh subscribers data"
                            >
                                <i class="fas fa-sync-alt"></i> Refresh
                            </el-button>

                            <ColumnVisibilityToggle
                                :visible-columns="visibleColumns"
                                @update:visible-columns="updateVisibleColumns"
                            ></ColumnVisibilityToggle>
                        </div>

                        <div class="sbsmn-subscribers-toolbar-row">
                            <el-button @click="showImportModal = true">
                                <i class="fas fa-upload"></i> Import
                            </el-button>

                            <el-button
                                @click="handleExportAllSubscribers"
                                :loading="exportingAll"
                            >
                                <i class="fas fa-download"></i> Export All
                            </el-button>
                        </div>

                    </div>
                </div>


                <!-- Bulk actions bar -->
                <div v-if="selectedSubscribers.length > 0" class="sbsmn-bulk-actions-bar">
                    <div class="sbsmn-bulk-info">
                        <i class="fas fa-check-circle"></i>
                        {{ selectedSubscribers.length }} subscriber(s) selected
                    </div>
                    <div class="sbsmn-bulk-actions">
                        <el-dropdown @command="handleBulkStatusChange" :disabled="bulkActionLoading">
                            <el-button type="warning" size="medium" :loading="bulkActionLoading">
                                <i class="fas fa-circle"></i>
                                <span v-if="!bulkActionLoading">Change Status</span>
                                <span v-else>Processing...</span>
                                <i class="el-icon-arrow-down el-icon--right"></i>
                            </el-button>
                            <template #dropdown>
                                <el-dropdown-menu>
                                    <el-dropdown-item command="active"><i class="fas fa-check-circle"></i> Active</el-dropdown-item>
                                    <el-dropdown-item command="pending"><i class="fas fa-hourglass-half"></i> Pending</el-dropdown-item>
                                    <el-dropdown-item command="unsubscribed"><i class="fas fa-times-circle"></i> Unsubscribed</el-dropdown-item>
                                    <el-dropdown-item command="bounced"><i class="fas fa-redo"></i> Bounced</el-dropdown-item>
                                    <el-dropdown-item command="complained"><i class="fas fa-exclamation-triangle"></i> Complained</el-dropdown-item>
                                </el-dropdown-menu>
                            </template>
                        </el-dropdown>

                        <el-dropdown @command="handleBulkContactTypeChange" :disabled="bulkActionLoading">
                            <el-button type="warning" size="medium" :loading="bulkActionLoading">
                                <i class="fas fa-user-tag"></i>
                                <span v-if="!bulkActionLoading">Change Type</span>
                                <span v-else>Processing...</span>
                                <i class="el-icon-arrow-down el-icon--right"></i>
                            </el-button>
                            <template #dropdown>
                                <el-dropdown-menu>
                                    <el-dropdown-item command="subscriber"><i class="fas fa-user"></i> Subscriber</el-dropdown-item>
                                    <el-dropdown-item command="customer"><i class="fas fa-user-check"></i> Customer</el-dropdown-item>
                                    <el-dropdown-item command="lead"><i class="fas fa-user-clock"></i> Lead</el-dropdown-item>
                                </el-dropdown-menu>
                            </template>
                        </el-dropdown>

                        <el-dropdown @command="handleBulkAddToList" :disabled="bulkActionLoading">
                            <el-button type="success" size="medium" :loading="bulkActionLoading">
                                <i class="fas fa-list"></i>
                                <span v-if="!bulkActionLoading">Add to List</span>
                                <span v-else>Processing...</span>
                                <i class="el-icon-arrow-down el-icon--right"></i>
                            </el-button>
                            <template #dropdown>
                                <el-dropdown-menu>
                                    <el-dropdown-item
                                        v-for="list in availableLists"
                                        :key="list.id"
                                        :command="list.id"
                                    >
                                        <i class="fas fa-layer-group"></i> {{ list.name }}
                                    </el-dropdown-item>
                                </el-dropdown-menu>
                            </template>
                        </el-dropdown>

                        <el-dropdown @command="handleBulkAddTag" :disabled="bulkActionLoading">
                            <el-button type="success" size="medium" :loading="bulkActionLoading">
                                <i class="fas fa-tags"></i>
                                <span v-if="!bulkActionLoading">Add Tag</span>
                                <span v-else>Processing...</span>
                                <i class="el-icon-arrow-down el-icon--right"></i>
                            </el-button>
                            <template #dropdown>
                                <el-dropdown-menu>
                                    <el-dropdown-item
                                        v-for="tag in availableTags"
                                        :key="tag.id"
                                        :command="tag.id"
                                    >
                                        <i class="fas fa-tag"></i> {{ tag.name }}
                                    </el-dropdown-item>
                                </el-dropdown-menu>
                            </template>
                        </el-dropdown>

                        <el-button type="info" size="medium" @click="handleBulkExport">
                            <i class="fas fa-download"></i> Export Selected
                        </el-button>

                        <el-button type="danger" size="medium" @click="handleBulkDelete" :loading="bulkDeleteLoading">
                            <i class="fas fa-trash-alt"></i> Delete Selected
                        </el-button>

                        <el-button type="text" size="medium" @click="selectedSubscribers = []" :disabled="bulkActionLoading">
                            <i class="fas fa-times"></i> Clear
                        </el-button>
                    </div>
                </div>

                <!-- Loading state -->
                <div v-if="loading" class="sbsmn-loading-container">
                    <div class="sbsmn-spinner">
                        <i class="fas fa-spinner fa-spin"></i>
                    </div>
                    <p>Loading subscribers...</p>
                </div>

                <!-- Empty state -->
                <div v-if="!loading && filteredSubscribers.length === 0" class="sbsmn-empty-state">
                    <i class="fas fa-users"></i>
                    <h3>No Subscribers Found</h3>
                    <p>Add your first subscriber to get started.</p>
                    <el-button type="primary" @click="handleAddSubscriber" class="sbsmn-not-found-add-btn">
                        <i class="fas fa-user-plus"></i> Add Subscriber
                    </el-button>
                </div>

                <!-- Main Table -->
                <el-card v-if="!loading && filteredSubscribers.length > 0" class="sbsmn-subscribers-table-card">
                    <el-table
                        :data="paginatedSubscribers"
                        stripe
                        style="width: 100%"
                        height="820"
                        @selection-change="handleSelectionChange"
                        @row-click="handleRowClick"
                    >
                        <el-table-column type="selection" width="50"></el-table-column>
                        <el-table-column prop="id" label="ID" width="70" align="center" sortable fixed="left"></el-table-column>

                        <!-- NAME COLUMN - Beautiful Profile Card with status bg -->
                        <el-table-column v-if="visibleColumns.name" label="Name" min-width="340" sortable fixed="left">
                            <template #default="{ row }">
                                <div
                                    class="sbsmn-profile-card"
                                    :class="getStatusBgClass(row.status)"
                                >
                                    <!-- Avatar with engagement ring (LinkedIn-style) -->
                                    <div class="sbsmn-avatar-wrap">
                                        <div
                                            class="sbsmn-avatar-ring"
                                            :class="getEngagementRingClass(row.engagement_score)"
                                            :title="getEngagementLevel(row.engagement_score) + ' (' + (row.engagement_score || 0) + '/100)'"
                                        >
                                            <div class="sbsmn-avatar" v-html="showavatarimage(row.avatar_url, row.first_name, row.last_name, row.email)"></div>
                                        </div>

                                        <!-- Notes indicator badge -->
                                        <el-tooltip
                                            v-if="row.latest_note"
                                            placement="top"
                                            effect="dark"
                                            popper-class="sbsmn-note-tooltip"
                                        >
                                            <template #content>
                                                <div class="sbsmn-note-preview">
                                                    <div class="sbsmn-note-preview-header">
                                                        <i class="fas fa-sticky-note"></i>
                                                        <strong>Latest Note</strong>
                                                        <span v-if="row.latest_note.total_count > 1" class="sbsmn-note-count">
                                                            (+{{ row.latest_note.total_count - 1 }} more)
                                                        </span>
                                                    </div>
                                                    <div v-if="row.latest_note.title" class="sbsmn-note-title">{{ row.latest_note.title }}</div>
                                                    <div class="sbsmn-note-excerpt">{{ row.latest_note.excerpt }}</div>
                                                    <div class="sbsmn-note-meta">
                                                        <span class="sbsmn-note-type"><i class="fas fa-tag"></i> {{ formatNoteType(row.latest_note.type) }}</span>
                                                        <span class="sbsmn-note-date">{{ formatDate(row.latest_note.created_at) }}</span>
                                                    </div>
                                                </div>
                                            </template>
                                            <div class="sbsmn-notes-badge" @click.stop>
                                                <i class="fas fa-sticky-note"></i>
                                                <span v-if="row.latest_note.total_count > 1" class="sbsmn-notes-count">{{ row.latest_note.total_count }}</span>
                                            </div>
                                        </el-tooltip>
                                    </div>

                                    <!-- Profile Info - 4 rows: Name, Email, Engagement, Company -->
                                    <div class="sbsmn-profile-info">
                                        <!-- Row 1: Name + WP role badge -->
                                        <div class="sbsmn-profile-name-row">
                                            <span class="sbsmn-profile-name">
                                                <span v-if="row.prefix" class="sbsmn-prefix">{{ row.prefix }}</span>
                                                {{ row.first_name }} {{ row.last_name }}
                                            </span>
                                            <span
                                                v-if="row.wp_user_role"
                                                class="sbsmn-wp-badge"
                                                :class="getWpRoleBadgeClass(row.wp_user_role)"
                                            >
                                                <i :class="getWpRoleIcon(row.wp_user_role)"></i>
                                                {{ formatWpRole(row.wp_user_role) }}
                                            </span>
                                        </div>

                                        <!-- Row 2: Email + copy -->
                                        <div class="sbsmn-profile-email-row">
                                            <span class="sbsmn-email-addr">{{ row.email }}</span>
                                            <el-button
                                                type="text"
                                                size="small"
                                                @click.stop="copyToClipboard(row.email)"
                                                class="sbsmn-copy-btn"
                                                title="Copy email"
                                            >
                                                <i class="fas fa-copy"></i>
                                            </el-button>
                                        </div>

                                        <!-- Row 3: Engagement mini badge -->
                                        <div class="sbsmn-engagement-mini" :style="{ color: getEngagementColor(row.engagement_score) }">
                                            <span class="sbsmn-engagement-dot" :style="{ background: getEngagementColor(row.engagement_score) }"></span>
                                            {{ getEngagementLevel(row.engagement_score) }} · {{ row.engagement_score || 0 }}/100
                                        </div>

                                        <!-- Row 4: Company name (if available) -->
                                        <div
                                            v-if="row.companies && row.companies.length > 0"
                                            class="sbsmn-profile-company-row"
                                        >
                                            <i class="fas fa-building"></i>
                                            <span class="sbsmn-profile-company-name">{{ row.companies[0].name }}</span>
                                            <span
                                                v-if="row.companies.length > 1"
                                                class="sbsmn-profile-company-more"
                                            >+{{ row.companies.length - 1 }}</span>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </el-table-column>

                        <!-- LOCATION COLUMN - Both subscriber + analytics location -->
                        <el-table-column v-if="visibleColumns.location" label="Location" min-width="220" sortable >
                            <template #default="{ row }">
                                <el-tooltip placement="top" effect="dark" popper-class="sbsmn-location-tooltip">
                                    <template #content>
                                        <div class="sbsmn-tooltip-location">
                                            <!-- Subscriber location section -->
                                            <div class="sbsmn-tooltip-section">
                                                <div class="sbsmn-tooltip-title"><i class="fas fa-home"></i> Subscriber Location</div>
                                                <div v-if="row.address_line_1"><strong>Address:</strong> {{ row.address_line_1 }}{{ row.address_line_2 ? ', ' + row.address_line_2 : '' }}</div>
                                                <div v-if="row.city"><strong>City:</strong> {{ row.city }}</div>
                                                <div v-if="row.state"><strong>State:</strong> {{ row.state }}</div>
                                                <div v-if="row.postal_code"><strong>Postal Code:</strong> {{ row.postal_code }}</div>
                                                <div v-if="row.country"><strong>Country:</strong> {{ getCountryFlag(row.country_code) }} {{ row.country }}</div>
                                                <div v-if="row.country_code"><strong>Country Code:</strong> {{ row.country_code }}</div>
                                                <div v-if="row.timezone"><strong>Timezone:</strong> {{ row.timezone }}</div>
                                                <div v-if="row.language"><strong>Language:</strong> {{ row.language }}</div>
                                                <div v-if="!row.city && !row.country && !row.address_line_1" style="color: #94a3b8;">No subscriber location data</div>
                                            </div>

                                            <div
                                                v-if="row.analytics_country_name || row.analytics_city || row.analytics_region_name"
                                                class="sbsmn-tooltip-divider"
                                            ></div>

                                            <!-- Analytics location section -->
                                            <div
                                                v-if="row.analytics_country_name || row.analytics_city || row.analytics_region_name"
                                                class="sbsmn-tooltip-section"
                                            >
                                                <div class="sbsmn-tooltip-title"><i class="fas fa-chart-line"></i> Latest Analytics Location</div>
                                                <div v-if="row.analytics_city"><strong>City:</strong> {{ row.analytics_city }}</div>
                                                <div v-if="row.analytics_region_name"><strong>Region:</strong> {{ row.analytics_region_name }}</div>
                                                <div v-if="row.analytics_country_name"><strong>Country:</strong> {{ getCountryFlag(row.analytics_country_code) }} {{ row.analytics_country_name }}</div>
                                                <div v-if="row.analytics_country_code"><strong>Country Code:</strong> {{ row.analytics_country_code }}</div>
                                            </div>
                                        </div>
                                    </template>
                                    <div class="sbsmn-location-cell">
                                        <!-- Subscriber location (top) -->
                                        <div class="sbsmn-location-line" v-if="row.city || row.country">
                                            <span class="sbsmn-location-flag" v-if="getCountryFlag(row.country_code)">{{ getCountryFlag(row.country_code) }}</span>
                                            <span class="sbsmn-location-flag sbsmn-location-flag-fallback" v-else><i class="fas fa-home"></i></span>
                                            <span class="sbsmn-location-text">
                                                {{ row.city || '' }}<span v-if="row.city && row.country">, </span>{{ row.country || '' }}
                                            </span>
                                        </div>

                                        <!-- Analytics location (bottom) -->
                                        <div
                                            class="sbsmn-location-line sbsmn-location-analytics"
                                            v-if="row.analytics_city || row.analytics_country_name"
                                        >
                                            <span class="sbsmn-location-flag" v-if="getCountryFlag(row.analytics_country_code)">{{ getCountryFlag(row.analytics_country_code) }}</span>
                                            <span class="sbsmn-location-flag sbsmn-location-flag-fallback" v-else><i class="fas fa-chart-line"></i></span>
                                            <span class="sbsmn-location-text">
                                                {{ row.analytics_city || '' }}<span v-if="row.analytics_city && row.analytics_country_name">, </span>{{ row.analytics_country_name || '' }}
                                            </span>
                                        </div>

                                        <!-- Fallback if both empty -->
                                        <div class="sbsmn-location-line" v-if="!row.city && !row.country && !row.analytics_city && !row.analytics_country_name">
                                            <span class="sbsmn-location-flag sbsmn-location-flag-fallback"><i class="fas fa-globe"></i></span>
                                            <span class="sbsmn-location-text sbsmn-location-unknown">Unknown</span>
                                        </div>
                                    </div>
                                </el-tooltip>
                            </template>
                        </el-table-column>

                        <!-- COMPANY COLUMN - With details tooltip -->
                        <el-table-column v-if="visibleColumns.company" label="Company" min-width="220">
                            <template #default="{ row }">
                                <div v-if="row.companies && row.companies.length > 0">
                                    <el-tooltip
                                        v-for="(comp, idx) in row.companies.slice(0, 2)"
                                        :key="comp.id"
                                        placement="top"
                                        effect="dark"
                                        popper-class="sbsmn-large-tooltip"
                                    >
                                        <template #content>
                                            <div class="sbsmn-company-tooltip">
                                                <div class="sbsmn-tooltip-title"><i class="fas fa-building"></i> {{ comp.name }}</div>
                                                <div v-if="comp.industry"><strong>Industry:</strong> {{ comp.industry }}</div>
                                                <div v-if="comp.company_size"><strong>Size:</strong> {{ comp.company_size }}</div>
                                                <div v-if="comp.website"><strong>Website:</strong> {{ comp.website }}</div>
                                                <div v-if="comp.city || comp.country">
                                                    <strong>HQ:</strong> {{ comp.city }}<span v-if="comp.city && comp.country">, </span>{{ comp.country }}
                                                </div>
                                                <div v-if="!comp.industry && !comp.company_size && !comp.website && !comp.city && !comp.country" style="color: #94a3b8;">
                                                    No additional details available
                                                </div>
                                            </div>
                                        </template>
                                        <div class="sbsmn-company-item" :class="{ 'sbsmn-company-item-stacked': idx > 0 }">
                                            <img
                                                v-if="comp.logo_url"
                                                :src="comp.logo_url"
                                                :alt="comp.name"
                                                class="sbsmn-company-logo"
                                            />
                                            <span v-else class="sbsmn-company-logo-fallback">
                                                <i class="fas fa-building"></i>
                                            </span>
                                            <div class="sbsmn-company-text">
                                                <div class="sbsmn-company-name">{{ comp.name }}</div>
                                                <div v-if="comp.industry" class="sbsmn-company-industry">{{ comp.industry }}</div>
                                            </div>
                                        </div>
                                    </el-tooltip>
                                    <span v-if="row.companies.length > 2" class="sbsmn-company-more">
                                        +{{ row.companies.length - 2 }} more
                                    </span>
                                </div>
                                <span v-else class="sbsmn-na-text">No company</span>
                            </template>
                        </el-table-column>

                        <el-table-column v-if="visibleColumns.phone" prop="phone" label="Phone" width="140" show-overflow-tooltip></el-table-column>

                        <el-table-column v-if="visibleColumns.status" label="Status" width="130" align="center">
                            <template #default="{ row }">
                                <el-tag :type="statusType(row.status)" effect="light">
                                    <i :class="statusIcon(row.status)"></i>
                                    {{ formatStatus(row.status) }}
                                </el-tag>
                            </template>
                        </el-table-column>

                        <el-table-column
                            v-if="visibleColumns.contact_type"
                            label="Type"
                            width="120"
                            align="center">
                            <template #default="{ row }">
                                <el-tag
                                    v-if="row.contact_type === 'subscriber'"
                                    class="sbsmn-contact-tag-subscriber"
                                    effect="light">
                                    <i class="fas fa-user"></i>
                                    Subscriber
                                </el-tag>
                                <el-tag
                                    v-else-if="row.contact_type === 'lead'"
                                    class="sbsmn-contact-tag-lead"
                                    effect="light">
                                    <i class="fas fa-user-clock"></i>
                                    Lead
                                </el-tag>
                                <el-tag
                                    v-else-if="row.contact_type === 'customer'"
                                    class="sbsmn-contact-tag-customer"
                                    effect="light">
                                    <i class="fas fa-user-check"></i>
                                    Customer
                                </el-tag>
                            </template>
                        </el-table-column>

                        <!-- Engagement score visual bar -->
                        <el-table-column v-if="visibleColumns.engagement_score" label="Engagement" width="160" align="center" sortable>
                            <template #default="{ row }">
                                <el-tooltip placement="top" effect="dark" popper-class="sbsmn-large-tooltip">
                                    <template #content>
                                        <div class="sbsmn-tooltip-engagement">
                                            <div class="sbsmn-tooltip-title"><i class="fas fa-fire"></i> Engagement Details</div>
                                            <div><strong>Score:</strong> {{ row.engagement_score || 0 }} / 100</div>
                                            <div><strong>Level:</strong> {{ getEngagementLevel(row.engagement_score) }}</div>
                                            <div><strong>Max Score:</strong> {{ row.max_engagement_score || 0 }}</div>
                                            <div><strong>Total Points:</strong> {{ formatNumber(row.total_points) }}</div>
                                        </div>
                                    </template>
                                    <div class="sbsmn-engagement-bar-wrapper">
                                        <div class="sbsmn-engagement-bar">
                                            <div class="sbsmn-engagement-fill" :style="{ width: (row.engagement_score || 0) + '%', background: getEngagementColor(row.engagement_score) }"></div>
                                        </div>
                                        <span class="sbsmn-engagement-value" :style="{ color: getEngagementColor(row.engagement_score) }">{{ row.engagement_score || 0 }}</span>
                                    </div>
                                </el-tooltip>
                            </template>
                        </el-table-column>

                        <el-table-column v-if="visibleColumns.lifetime_value" label="LTV" width="120" align="right" sortable>
                            <template #default="{ row }">
                                <div class="sbsmn-ltv-value">
                                    {{ '$' + formatNumber(row.life_time_value) }}
                                </div>
                            </template>
                        </el-table-column>

                        <el-table-column v-if="visibleColumns.total_points" label="Points" width="100" align="right" sortable>
                            <template #default="{ row }">
                                <div class="sbsmn-points-value">
                                    {{ formatNumber(row.total_points) }}
                                </div>
                            </template>
                        </el-table-column>

                        <el-table-column v-if="visibleColumns.referrer" prop="referrer" label="Referrer" width="180">
                            <template #default="{ row }">
                                <el-tooltip v-if="row.referrer" :content="row.referrer" placement="top" :show-after="300" popper-class="sbsmn-large-tooltip">
                                    <el-tag class="sbsmn-referrer-tag" effect="light"><i class="fas fa-link"></i><span class="sbsmn-referrer-text">{{ row.referrer }}</span></el-tag>
                                </el-tooltip>
                            </template>
                        </el-table-column>

                        <el-table-column v-if="visibleColumns.subscribed_at" label="Subscribed" width="160" align="center" sortable>
                            <template #default="{ row }">
                                <div class="sbsmn-date-cell">
                                    <div class="sbsmn-date-text">{{ formatDate(row.subscribed_at) }}</div>
                                    <div class="sbsmn-date-ago">{{ getTimeAgo(row.subscribed_at) }}</div>
                                </div>
                            </template>
                        </el-table-column>

                        <el-table-column v-if="visibleColumns.last_activity" label="Last Activity" width="160" align="center">
                            <template #default="{ row }">
                                <el-tooltip v-if="row.last_activity" placement="top" effect="dark" popper-class="sbsmn-large-tooltip">
                                    <template #content>
                                        <div>
                                            <div><strong>Activity:</strong> {{ row.last_activity }}</div>
                                            <div><strong>Time:</strong> {{ formatDate(row.last_activity_at) }} {{ getTimeAgo(row.last_activity_at) }}</div>
                                        </div>
                                    </template>
                                    <div class="sbsmn-date-cell">
                                        <div class="sbsmn-date-text">{{ formatDate(row.last_activity_at) }}</div>
                                        <div class="sbsmn-date-ago">{{ row.last_activity || 'None' }}</div>
                                    </div>
                                </el-tooltip>
                                <div v-else class="sbsmn-date-cell">
                                    <div class="sbsmn-date-text">N/A</div>
                                </div>
                            </template>
                        </el-table-column>

                        <el-table-column v-if="visibleColumns.lists" label="Lists" min-width="200">
                            <template #default="{ row }">
                                <div class="sbsmn-lists-badges">
                                    <el-tag
                                        v-for="list in row.lists"
                                        :key="list.id"
                                        size="small"
                                        effect="light"
                                        class="sbsmn-list-tag"
                                    >
                                        <i class="fas fa-layer-group"></i> {{ list.name }}
                                    </el-tag>
                                    <span v-if="!row.lists || row.lists.length === 0" class="sbsmn-na-text">None</span>
                                </div>
                            </template>
                        </el-table-column>

                        <el-table-column v-if="visibleColumns.tags" label="Tags" min-width="200">
                            <template #default="{ row }">
                                <div class="sbsmn-tags-badges">
                                    <el-tag
                                        v-for="tag in row.tags"
                                        :key="tag.id"
                                        size="small"
                                        effect="plain"
                                        class="sbsmn-tag-badge"
                                    >
                                        <i class="fas fa-tag"></i> {{ tag.name }}
                                    </el-tag>
                                    <span v-if="!row.tags || row.tags.length === 0" class="sbsmn-na-text">None</span>
                                </div>
                            </template>
                        </el-table-column>

                        <el-table-column v-if="visibleColumns.ip_address" label="IP Address" width="140" align="center" show-overflow-tooltip>
                            <template #default="{ row }">
                                <span class="sbsmn-ip-addr">{{ row.ip_address || 'N/A' }}</span>
                            </template>
                        </el-table-column>

                        <el-table-column label="Actions" width="200" fixed="right" align="center">
                            <template #default="{ row }">
                                <el-button-group>
                                    <el-button type="primary" size="small" @click.stop="handleViewSubscriber(row.id)">
                                        <i class="fas fa-eye"></i> View
                                    </el-button>
                                    <el-button type="info" size="small" @click.stop="handleEditSubscriber(row)">
                                        <i class="fas fa-edit"></i> Edit
                                    </el-button>
                                    <el-button type="danger" size="small" @click.stop="handleDeleteSubscriber(row.id)" :loading="deletingId === row.id">
                                        <i class="fas fa-trash"></i>
                                    </el-button>
                                </el-button-group>
                            </template>
                        </el-table-column>
                    </el-table>

                    <!-- ROBUST PAGINATION -->
                    <div class="sbsmn-pagination-wrapper">
                        <div class="sbsmn-pagination-info">
                            Showing {{ (pagination.currentPage - 1) * pagination.pageSize + 1 }} to
                            {{ Math.min(pagination.currentPage * pagination.pageSize, pagination.total) }}
                            of {{ pagination.total }} subscribers
                            <span v-if="pagination.totalPages > 0" class="sbsmn-pagination-pages">
                                (Page {{ pagination.currentPage }} of {{ pagination.totalPages }})
                            </span>
                        </div>
                        <el-pagination
                            v-model:current-page="pagination.currentPage"
                            v-model:page-size="pagination.pageSize"
                            :page-sizes="[10, 20, 50, 100, 500, 1000, 10000, 20000, 50000, 100000, 200000, 500000, 1000000]"
                            :total="pagination.total"
                            layout="total, sizes, prev, pager, next, jumper"
                            @current-change="handlePageChange"
                            @size-change="handlePageSizeChange"
                        ></el-pagination>
                    </div>
                </el-card>

            </div>

            <AddSubscriberModal
                :visible="showAddModal"
                :editing-subscriber="editingSubscriber"
                :available-lists="availableLists"
                :available-tags="availableTags"
                @save="handleSubscriberSaved"
                @close="showAddModal = false"
            ></AddSubscriberModal>

            <ImportSubscribersModal
                :visible="showImportModal"
                :available-lists="availableLists"
                :available-tags="availableTags"
                @import="handleSubscriberSaved"
                @close="showImportModal = false"
            ></ImportSubscribersModal>

            <ViewSubscriberDrawer
                :visible="showViewModal"
                :subscriber-id="viewingSubscriberId"
                @close="showViewModal = false"
            ></ViewSubscriberDrawer>
        </div>
    `,

    components: { ColumnVisibilityToggle, AddSubscriberModal, ImportSubscribersModal, SubscriberDetailsPage },
    setup() {
        const loading = ref(false);
        const bulkDeleteLoading = ref(false);
        const showAddModal = ref(false);
        const showImportModal = ref(false);
        const showViewModal = ref(false);
        const searchQuery = ref('');
        const filterStatus = ref('');
        const filterContactType = ref('');
        const filterList = ref('');
        const filterTag = ref('');
        const selectedSubscribers = ref([]);
        const deletingId = ref(null);
        const viewingSubscriberId = ref(null);
        const subscribers = ref([]);
        const editingSubscriber = ref(null);
        const availableLists = ref([]);
        const availableTags = ref([]);
        const filterDateRange = ref(null);

        // NEW: Additional filter refs (WhatsApp REMOVED)
        const filterCountry = ref('');
        const filterLanguage = ref('');
        const filterEngagementLevel = ref('');
        const filterCompany = ref('');

        // Filter option data
        const availableCountries = ref([]);
        const availableLanguages = ref([]);
        const availableCompanies = ref([]);
        const engagementLevels = ref([
            { value: 'champion', label: 'Champion (90-100)' },
            { value: 'highly_engaged', label: 'Highly Engaged (70-89)' },
            { value: 'active', label: 'Active (50-69)' },
            { value: 'warm', label: 'Warm (30-49)' },
            { value: 'at_risk', label: 'At Risk (10-29)' },
            { value: 'dormant', label: 'Dormant (0-9)' }
        ]);

        const bulkActionLoading = ref(false);

        // Subscriber detail page state
        const showSubscriberDetailPage = ref(false);
        const selectedSubscriberId = ref(null);

        const handleRowClick = (row) => {
            selectedSubscriberId.value = row.id;
            showSubscriberDetailPage.value = true;
        };

        const handleBackToList = () => {
            showSubscriberDetailPage.value = false;
            selectedSubscriberId.value = null;
        };

        const exportingAll = ref(false);

        /**
         * Export All with confirmation dialog
         */
        const handleExportAllSubscribers = async () => {
            try {
                await ElMessageBox.confirm(
                    'Are you sure you want to export ALL subscribers? This will export every subscriber in the database regardless of current filters. This may take a while depending on the total number of subscribers.',
                    'Confirm Export All',
                    {
                        confirmButtonText: 'Yes, Export All',
                        cancelButtonText: 'Cancel',
                        type: 'warning',
                        confirmButtonClass: 'el-button--warning'
                    }
                );

                exportingAll.value = true;
                const url = new URL(window.ajaxurl || '/wp-admin/admin-ajax.php', window.location.origin);
                url.searchParams.append('action', 'ccspmailer_admin_action');
                url.searchParams.append('admin_action', 'export_all_subscribers_vue');
                url.searchParams.append('nonce', ccspmailer_admin.nonce);

                window.location.href = url.toString();

                ElNotification({
                    title: 'Export Started',
                    message: 'Your export is being prepared. You will be prompted to download the file shortly.',
                    type: 'success',
                    duration: 3000,
                    position: 'bottom-right'
                });

            } catch (error) {
                if (error !== 'cancel') {
                    console.error('Error exporting:', error);
                    ElNotification({
                        title: 'Export Failed',
                        message: 'Failed to export subscribers. Error: ' + (error.message || error),
                        type: 'error',
                        duration: 3000,
                        position: 'bottom-right'
                    });
                } else {
                    ElNotification({
                        title: 'Export Cancelled',
                        message: 'Export operation was cancelled.',
                        type: 'info',
                        duration: 2000,
                        position: 'bottom-right'
                    });
                }
            } finally {
                exportingAll.value = false;
            }
        };

        // PAGINATION STATE
        const pagination = reactive({
            currentPage: 1,
            pageSize: 20,
            total: 0,
            totalPages: 0
        });

        // DATE SHORTCUTS for the date range picker
        const dateShortcuts = [
            {
                text: 'Last day',
                value: () => {
                    const end = new Date();
                    const start = new Date();
                    start.setDate(start.getDate() - 1);
                    return [start, end];
                }
            },
            {
                text: 'Last week',
                value: () => {
                    const end = new Date();
                    const start = new Date();
                    start.setDate(start.getDate() - 7);
                    return [start, end];
                }
            },
            {
                text: 'Last 3 weeks',
                value: () => {
                    const end = new Date();
                    const start = new Date();
                    start.setDate(start.getDate() - 21);
                    return [start, end];
                }
            },
            {
                text: 'Last month',
                value: () => {
                    const end = new Date();
                    const start = new Date();
                    start.setMonth(start.getMonth() - 1);
                    return [start, end];
                }
            },
            {
                text: 'Last quarter',
                value: () => {
                    const end = new Date();
                    const start = new Date();
                    start.setMonth(start.getMonth() - 3);
                    return [start, end];
                }
            },
            {
                text: 'Last 4 months',
                value: () => {
                    const end = new Date();
                    const start = new Date();
                    start.setMonth(start.getMonth() - 4);
                    return [start, end];
                }
            },
            {
                text: 'Last 6 months',
                value: () => {
                    const end = new Date();
                    const start = new Date();
                    start.setMonth(start.getMonth() - 6);
                    return [start, end];
                }
            },
            {
                text: 'Last year',
                value: () => {
                    const end = new Date();
                    const start = new Date();
                    start.setFullYear(start.getFullYear() - 1);
                    return [start, end];
                }
            }
        ];

        const visibleColumns = reactive({
            name: true,
            location: true,
            company: true,
            phone: false,
            status: true,
            contact_type: false,
            engagement_score: true,
            total_points: false,
            lifetime_value: false,
            referrer: false,
            subscribed_at: true,
            last_activity: false,
            lists: true,
            tags: true,
            ip_address: false
        });

        // Stats State
        const stats = ref({
            total_subscribers: 0,
            active_subscribers: 0,
            pending_confirmation: 0,
            unsubscribed: 0,
            bounced: 0,
            complained: 0,
            countries_count: 0,
            avg_engagement: 0,
            loading: false
        });

        const refreshing = ref(false);

        const statsCards = computed(() => {
            return [
                {
                    icon: 'fas fa-users',
                    title: 'Total Subscribers',
                    description: 'All subscribers in your mailing list',
                    value: stats.value.total_subscribers,
                    color: '#3b82f6',
                    bgColor: '#eff6ff'
                },
                {
                    icon: 'fas fa-check-circle',
                    title: 'Active Subscribers',
                    description: 'Subscribers currently receiving emails',
                    value: stats.value.active_subscribers,
                    color: '#10b981',
                    bgColor: '#f0fdf4'
                },
                {
                    icon: 'fas fa-hourglass-half',
                    title: 'Pending Confirmation',
                    description: 'Subscribers waiting to verify their email',
                    value: stats.value.pending_confirmation,
                    color: '#f59e0b',
                    bgColor: '#fffbeb'
                },
                {
                    icon: 'fas fa-times-circle',
                    title: 'Users who opt out',
                    description: 'Unsubscribed | Bounced | Complained',
                    value: `${stats.value.unsubscribed || 0} | ${stats.value.bounced || 0} | ${stats.value.complained || 0}`,
                    color: '#ef4444',
                    bgColor: '#fef2f2'
                }
            ];
        });

        const fetchStats = async () => {
            stats.value.loading = true;
            try {
                const formData = new URLSearchParams({
                    action: 'ccspmailer_admin_action',
                    admin_action: 'get_subscribers_stats_subs_maintbl',
                    nonce: ccspmailer_admin.nonce
                });

                const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    stats.value = {
                        total_subscribers: data.data.total_subscribers || 0,
                        active_subscribers: data.data.active_subscribers || 0,
                        pending_confirmation: data.data.pending_confirmation || 0,
                        unsubscribed: data.data.unsubscribed || 0,
                        bounced: data.data.bounced || 0,
                        complained: data.data.complained || 0,
                        countries_count: data.data.countries_count || 0,
                        avg_engagement: data.data.avg_engagement || 0,
                        loading: false
                    };
                } else {
                    stats.value.loading = false;
                }
            } catch (error) {
                console.error('Error fetching stats:', error);
                stats.value.loading = false;
            }
        };

        const handleRefresh = async () => {
            refreshing.value = true;
            try {
                await Promise.all([
                    fetchSubscribers(),
                    fetchStats(),
                    fetchFilterOptions()
                ]);

                ElNotification({
                    title: 'Data Refreshed',
                    message: 'Subscribers data refreshed successfully!',
                    type: 'success',
                    duration: 2000,
                    position: 'bottom-right'
                });

            } catch (error) {
                console.error('Error refreshing data:', error);
                ElNotification({
                    title: 'Refresh Failed',
                    message: 'Failed to refresh data. Please try again.',
                    type: 'error',
                    duration: 3000,
                    position: 'bottom-right'
                });
            } finally {
                refreshing.value = false;
            }
        };

        const filteredSubscribers = computed(() => {
            return subscribers.value;
        });

        const paginatedSubscribers = computed(() => {
            return subscribers.value;
        });

        const fetchSubscribers = async () => {
            loading.value = true;
            try {
                let filterDateStart = '';
                let filterDateEnd = '';

                if (filterDateRange.value && Array.isArray(filterDateRange.value) && filterDateRange.value.length === 2) {
                    filterDateStart = filterDateRange.value[0] instanceof Date
                        ? filterDateRange.value[0].toISOString().split('T')[0]
                        : filterDateRange.value[0];
                    filterDateEnd = filterDateRange.value[1] instanceof Date
                        ? filterDateRange.value[1].toISOString().split('T')[0]
                        : filterDateRange.value[1];
                }

                const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                    method: 'POST',
                    body: new URLSearchParams({
                        action: 'ccspmailer_admin_action',
                        admin_action: 'get_subscribers_subs_maintbl',
                        nonce: ccspmailer_admin.nonce,
                        page: pagination.currentPage,
                        per_page: pagination.pageSize,
                        search: searchQuery.value,
                        filter_status: filterStatus.value,
                        filter_contact_type: filterContactType.value,
                        filter_list: filterList.value,
                        filter_tag: filterTag.value,
                        filter_date_start: filterDateStart,
                        filter_date_end: filterDateEnd,
                        filter_country: filterCountry.value,
                        filter_language: filterLanguage.value,
                        filter_engagement_level: filterEngagementLevel.value,
                        filter_company: filterCompany.value
                    })
                });

                const data = await response.json();
                if (data.success) {
                    subscribers.value = Array.isArray(data.data.subscribers) ? data.data.subscribers : [];
                    pagination.total = data.data.total;
                    pagination.totalPages = data.data.total_pages;
                    pagination.currentPage = data.data.page;
                    pagination.pageSize = data.data.per_page;
                } else {
                    ElNotification({
                        title: 'Load Failed',
                        message: data.data || 'Failed to load subscribers',
                        type: 'error',
                        duration: 3000,
                        position: 'bottom-right'
                    });
                }
            } catch (error) {
                console.error('Error fetching subscribers:', error);
                ElNotification({
                    title: 'Load Failed',
                    message: 'Failed to load subscribers. Error: ' + (error.message || error),
                    type: 'error',
                    duration: 3000,
                    position: 'bottom-right'
                });
            } finally {
                loading.value = false;
            }
        };

        const fetchLists = async () => {
            try {
                const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                    method: 'POST',
                    body: new URLSearchParams({
                        action: 'ccspmailer_admin_action',
                        admin_action: 'get_lists_for_vue',
                        nonce: ccspmailer_admin.nonce
                    })
                });

                const data = await response.json();
                if (data.success) {
                    availableLists.value = Array.isArray(data.data) ? data.data : [];
                }
            } catch (error) {
                console.error('Error fetching lists:', error);
            }
        };

        const fetchTags = async () => {
            try {
                const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                    method: 'POST',
                    body: new URLSearchParams({
                        action: 'ccspmailer_admin_action',
                        admin_action: 'get_tags_for_vue',
                        nonce: ccspmailer_admin.nonce
                    })
                });

                const data = await response.json();
                if (data.success) {
                    availableTags.value = Array.isArray(data.data) ? data.data : [];
                }
            } catch (error) {
                console.error('Error fetching tags:', error);
            }
        };

        /**
         * Fetch filter options (countries, languages, companies)
         */
        const fetchFilterOptions = async () => {
            try {
                const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                    method: 'POST',
                    body: new URLSearchParams({
                        action: 'ccspmailer_admin_action',
                        admin_action: 'get_subscriber_filter_options_subs_maintbl',
                        nonce: ccspmailer_admin.nonce
                    })
                });

                const data = await response.json();
                if (data.success) {
                    availableCountries.value = data.data.countries || [];
                    availableLanguages.value = data.data.languages || [];
                    availableCompanies.value = data.data.companies || [];
                    if (data.data.engagement_levels) {
                        engagementLevels.value = data.data.engagement_levels;
                    }
                }
            } catch (error) {
                console.error('Error fetching filter options:', error);
            }
        };

        /**
         * DEBOUNCED SEARCH - 400ms delay
         */
        let searchDebounceTimer = null;
        const handleSearchDebounced = () => {
            clearTimeout(searchDebounceTimer);
            searchDebounceTimer = setTimeout(() => {
                pagination.currentPage = 1;
                fetchSubscribers();
            }, 400);
        };

        const handleFilterChange = () => {
            pagination.currentPage = 1;
            fetchSubscribers();
        };

        /**
         * Reset all filters
         */
        const resetAllFilters = () => {
            searchQuery.value = '';
            filterStatus.value = '';
            filterContactType.value = '';
            filterList.value = '';
            filterTag.value = '';
            filterDateRange.value = null;
            filterCountry.value = '';
            filterLanguage.value = '';
            filterEngagementLevel.value = '';
            filterCompany.value = '';
            pagination.currentPage = 1;
            fetchSubscribers();

            ElNotification({
                title: 'Filters Reset',
                message: 'All filters have been cleared.',
                type: 'info',
                duration: 2000,
                position: 'bottom-right'
            });
        };

        const handlePageChange = (newPage) => {
            pagination.currentPage = newPage;
            fetchSubscribers();
        };

        const handlePageSizeChange = (newSize) => {
            pagination.pageSize = newSize;
            pagination.currentPage = 1;
            fetchSubscribers();
        };

        const handleSelectionChange = (selection) => {
            selectedSubscribers.value = selection;
        };

        const handleAddSubscriber = () => {
            editingSubscriber.value = null;
            showAddModal.value = true;
        };

        const handleEditSubscriber = (subscriber) => {
            editingSubscriber.value = subscriber;
            showAddModal.value = true;
        };

        // const handleViewSubscriber = (subscriberId) => {
        //     viewingSubscriberId.value = subscriberId;
        //     showViewModal.value = true;
        // };

        // opening teh same detail page as when click teh subscriber row  
        const handleViewSubscriber = (subscriberId) => {
            selectedSubscriberId.value = subscriberId;
            showSubscriberDetailPage.value = true;
            showViewModal.value = false;
            viewingSubscriberId.value = null;
        };

        const handleDeleteSubscriber = async (subscriberId) => {
            try {
                await ElMessageBox.confirm(
                    'Are you sure you want to delete this subscriber? This action cannot be undone.',
                    'Delete Subscriber',
                    { confirmButtonText: 'Delete', cancelButtonText: 'Cancel', type: 'warning' }
                );

                deletingId.value = subscriberId;
                const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                    method: 'POST',
                    body: new URLSearchParams({
                        action: 'ccspmailer_admin_action',
                        admin_action: 'delete_subscriber_vue',
                        subscriber_id: subscriberId,
                        nonce: ccspmailer_admin.nonce
                    })
                });

                const data = await response.json();
                if (data.success) {
                    ElNotification({
                        title: 'Subscriber Deleted',
                        message: 'Subscriber deleted successfully!',
                        type: 'success',
                        duration: 3000,
                        position: 'bottom-right'
                    });
                    await fetchSubscribers();
                } else {
                    ElNotification({
                        title: 'Delete Failed',
                        message: data.data || 'Failed to delete subscriber',
                        type: 'error',
                        duration: 3000,
                        position: 'bottom-right'
                    });
                }
            } catch (error) {
                if (error !== 'cancel') {
                    console.error('Error:', error);
                    ElNotification({
                        title: 'Delete Failed',
                        message: 'Failed to delete subscriber. Error: ' + (error.message || error),
                        type: 'error',
                        duration: 3000,
                        position: 'bottom-right'
                    });
                }
            } finally {
                deletingId.value = null;
            }
        };

        const handleBulkDelete = async () => {
            try {
                await ElMessageBox.confirm(
                    `Delete ${selectedSubscribers.value.length} subscriber(s)? This action cannot be undone.`,
                    'Delete Subscribers',
                    { confirmButtonText: 'Delete', cancelButtonText: 'Cancel', type: 'warning' }
                );

                bulkDeleteLoading.value = true;
                let deletedCount = 0;

                const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                    method: 'POST',
                    body: new URLSearchParams({
                        action: 'ccspmailer_admin_action',
                        admin_action: 'bulk_delete_subscribers_vue_bulkaction',
                        subscribers_ids: JSON.stringify(selectedSubscribers.value.map(s => s.id)),
                        nonce: ccspmailer_admin.nonce
                    })
                });

                const data = await response.json();
                if (data.success) deletedCount = data.data.deleted_count || selectedSubscribers.value.length;

                ElNotification({
                    title: 'Subscribers Deleted',
                    message: data.data.message || `${deletedCount} subscriber(s) deleted successfully!`,
                    type: 'success',
                    duration: 5000,
                    position: 'bottom-right'
                });

                await fetchSubscribers();
            } catch (error) {
                if (error !== 'cancel') {
                    console.error('Error:', error);
                    ElNotification({
                        title: 'Delete Failed',
                        message: 'Failed to delete subscribers. Error: ' + (error.message || error),
                        type: 'error',
                        duration: 3000,
                        position: 'bottom-right'
                    });
                }
            } finally {
                bulkDeleteLoading.value = false;
            }
        };

        const handleBulkExport = () => {
            const subscriberIds = selectedSubscribers.value.map(s => s.id).join(',');
            window.location.href = `${window.ajaxurl}?action=ccspmailer_admin_action&admin_action=export_subscribers_vue&subscriber_ids=${subscriberIds}&nonce=${ccspmailer_admin.nonce}`;
            ElNotification({
                title: 'Export Started',
                message: 'Your export is being prepared. You will be prompted to download the file shortly.',
                type: 'success',
                duration: 3000,
                position: 'bottom-right'
            });
        };

        const handleSubscriberSaved = () => {
            fetchSubscribers();
        };

        const updateVisibleColumns = (newColumns) => {
            Object.assign(visibleColumns, newColumns);
            localStorage.setItem('sbsmn_subscriber_columns', JSON.stringify(visibleColumns));
        };

        // ===== HELPERS =====

        const statusType = (status) => {
            return {
                'active': 'success',
                'pending': 'warning',
                'unsubscribed': 'danger',
                'bounced': 'danger',
                'complained': 'danger'
            }[status] || 'info';
        };

        const statusIcon = (status) => {
            return {
                'active': 'fas fa-check-circle',
                'pending': 'fas fa-hourglass-half',
                'unsubscribed': 'fas fa-times-circle',
                'bounced': 'fas fa-redo',
                'complained': 'fas fa-exclamation-triangle'
            }[status] || 'fas fa-info-circle';
        };

        const formatStatus = (status) => {
            return status.charAt(0).toUpperCase() + status.slice(1);
        };

        // Country flag emoji from ISO2 code
        const getCountryFlag = (countryCode) => {
            if (!countryCode || typeof countryCode !== 'string') return '';
            const code = countryCode.trim().toUpperCase();
            if (code.length !== 2 || !/^[A-Z]{2}$/.test(code)) return '';
            return String.fromCodePoint(...[...code].map(c => 0x1F1E6 + c.charCodeAt(0) - 65));
        };

        // Engagement level from score
        const getEngagementLevel = (score) => {
            score = parseInt(score) || 0;
            if (score >= 90) return 'Champion';
            if (score >= 70) return 'Highly Engaged';
            if (score >= 50) return 'Active';
            if (score >= 30) return 'Warm';
            if (score >= 10) return 'At Risk';
            return 'Dormant';
        };

        // Engagement color from score
        const getEngagementColor = (score) => {
            score = parseInt(score) || 0;
            if (score >= 90) return '#10b981';
            if (score >= 70) return '#3b82f6';
            if (score >= 50) return '#06b6d4';
            if (score >= 30) return '#f59e0b';
            if (score >= 10) return '#f97316';
            return '#ef4444';
        };

        // Engagement ring class (LinkedIn-style ring around avatar)
        const getEngagementRingClass = (score) => {
            score = parseInt(score) || 0;
            if (score >= 90) return 'sbsmn-ring-champion';
            if (score >= 70) return 'sbsmn-ring-highly-engaged';
            if (score >= 50) return 'sbsmn-ring-active';
            if (score >= 30) return 'sbsmn-ring-warm';
            if (score >= 10) return 'sbsmn-ring-at-risk';
            return 'sbsmn-ring-dormant';
        };

        // Status-based background class for the profile card
        // Makes status scannable at-a-glance via row tinting
        const getStatusBgClass = (status) => {
            const classes = {
                'active': 'sbsmn-status-bg-active',
                'pending': 'sbsmn-status-bg-pending',
                'unsubscribed': 'sbsmn-status-bg-unsubscribed',
                'bounced': 'sbsmn-status-bg-bounced',
                'complained': 'sbsmn-status-bg-complained'
            };
            return classes[status] || '';
        };

        // WP role formatting & badge
        const formatWpRole = (role) => {
            if (!role) return '';
            return role.split('_').map(w => w.charAt(0).toUpperCase() + w.slice(1)).join(' ');
        };

        const getWpRoleIcon = (role) => {
            const icons = {
                'administrator': 'fas fa-crown',
                'editor': 'fas fa-edit',
                'author': 'fas fa-pen-fancy',
                'contributor': 'fas fa-pen',
                'subscriber': 'fas fa-user'
            };
            return icons[role] || 'fas fa-user-shield';
        };

        const getWpRoleBadgeClass = (role) => {
            const classes = {
                'administrator': 'sbsmn-wp-badge-admin',
                'editor': 'sbsmn-wp-badge-editor',
                'author': 'sbsmn-wp-badge-author',
                'contributor': 'sbsmn-wp-badge-contributor',
                'subscriber': 'sbsmn-wp-badge-subscriber'
            };
            return classes[role] || 'sbsmn-wp-badge-default';
        };

        // Note type formatting
        const formatNoteType = (type) => {
            if (!type) return 'General';
            return type.split('_').map(w => w.charAt(0).toUpperCase() + w.slice(1)).join(' ');
        };

        const formatDate = (dateString) => {
            if (!dateString) return 'N/A';
            const date = new Date(dateString);
            return date.toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'short',
                day: 'numeric'
            });
        };

        const getTimeAgo = (dateString) => {
            if (!dateString) return '';
            const date = new Date(dateString);
            const seconds = Math.floor((new Date() - date) / 1000);
            if (seconds < 60) return 'Just now';
            const minutes = Math.floor(seconds / 60);
            if (minutes < 60) return `${minutes}m ago`;
            const hours = Math.floor(minutes / 60);
            if (hours < 24) return `${hours}h ago`;
            const days = Math.floor(hours / 24);
            return `${days}d ago`;
        };

        const formatNumber = (num) => {
            return parseFloat(num || 0).toFixed(2);
        };

        const getInitials = (firstName, lastName) => {
            const first = (firstName || '').charAt(0).toUpperCase();
            const last = (lastName || '').charAt(0).toUpperCase();
            return (first + last) || 'U';
        };

        const showavatarimage = (avatarUrl, firstName = '', lastName = '', email = '') => {
            avatarUrl = avatarUrl?.trim();
            email = email?.trim().toLowerCase();

            let imageUrl = '';

            if (avatarUrl) {
                imageUrl = avatarUrl;
            } else if (ccspmailer_admin.enable_gravatar && email) {
                imageUrl = `https://www.gravatar.com/avatar/${md5(email)}`;
            }

            if (imageUrl) {
                return `<img src="${imageUrl}" alt="${firstName} ${lastName}" class="sbsmn-avatar-image">`;
            }

            return getInitials(firstName, lastName);
        };

        const copyToClipboard = (text) => {
            navigator.clipboard.writeText(text).then(() => {
                ElNotification({
                    title: 'Copied to Clipboard',
                    message: 'Email copied to clipboard!',
                    type: 'success',
                    duration: 2000,
                    position: 'bottom-right'
                });
            }).catch(err => {
                ElNotification({
                    title: 'Copy Failed',
                    message: 'Failed to copy email. Error: ' + (err.message || err),
                    type: 'error',
                    duration: 3000,
                    position: 'bottom-right'
                });
            });
        };

        // ===== BULK ACTIONS =====

        const handleBulkStatusChange = async (status) => {
            if (selectedSubscribers.value.length === 0) {
                ElNotification({ title: 'Error', message: 'No subscribers selected', type: 'error', duration: 3000, position: 'bottom-right' });
                return;
            }

            try {
                await ElMessageBox.confirm(
                    `Change status to "${status}" for ${selectedSubscribers.value.length} subscriber(s)?`,
                    'Confirm Bulk Action',
                    { confirmButtonText: 'Yes', cancelButtonText: 'No', type: 'warning' }
                );

                bulkActionLoading.value = true;
                const subscriberIds = selectedSubscribers.value.map(s => s.id);

                const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                    method: 'POST',
                    body: new URLSearchParams({
                        action: 'ccspmailer_admin_action',
                        admin_action: 'bulk_change_status_vue_bulkaction',
                        nonce: ccspmailer_admin.nonce,
                        subscriber_ids: JSON.stringify(subscriberIds),
                        status: status
                    })
                });

                const data = await response.json();

                if (data.success) {
                    ElNotification({ title: 'Success', message: `Status updated for ${data.data.updated_count} subscriber(s)`, type: 'success', duration: 3000, position: 'bottom-right' });
                    selectedSubscribers.value = [];
                    await fetchSubscribers();
                } else {
                    ElNotification({ title: 'Error', message: data.data || 'Failed to update status', type: 'error', duration: 3000, position: 'bottom-right' });
                }
            } catch (error) {
                if (error !== 'cancel') {
                    console.error('Error:', error);
                    ElNotification({ title: 'Error', message: 'An error occurred: ' + (error.message || error), type: 'error', duration: 3000, position: 'bottom-right' });
                }
            } finally {
                bulkActionLoading.value = false;
            }
        };

        const handleBulkContactTypeChange = async (contactType) => {
            if (selectedSubscribers.value.length === 0) {
                ElNotification({ title: 'Error', message: 'No subscribers selected', type: 'error', duration: 3000, position: 'bottom-right' });
                return;
            }

            try {
                await ElMessageBox.confirm(
                    `Change contact type to "${contactType}" for ${selectedSubscribers.value.length} subscriber(s)?`,
                    'Confirm Bulk Action',
                    { confirmButtonText: 'Yes', cancelButtonText: 'No', type: 'warning' }
                );

                bulkActionLoading.value = true;
                const subscriberIds = selectedSubscribers.value.map(s => s.id);

                const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                    method: 'POST',
                    body: new URLSearchParams({
                        action: 'ccspmailer_admin_action',
                        admin_action: 'bulk_change_contact_type_vue_bulkaction',
                        nonce: ccspmailer_admin.nonce,
                        subscriber_ids: JSON.stringify(subscriberIds),
                        contact_type: contactType
                    })
                });

                const data = await response.json();

                if (data.success) {
                    ElNotification({ title: 'Success', message: `Contact type updated for ${data.data.updated_count} subscriber(s)`, type: 'success', duration: 3000, position: 'bottom-right' });
                    selectedSubscribers.value = [];
                    await fetchSubscribers();
                } else {
                    ElNotification({ title: 'Error', message: data.data || 'Failed to update contact type', type: 'error', duration: 3000, position: 'bottom-right' });
                }
            } catch (error) {
                if (error !== 'cancel') {
                    console.error('Error:', error);
                    ElNotification({ title: 'Error', message: 'An error occurred: ' + (error.message || error), type: 'error', duration: 3000, position: 'bottom-right' });
                }
            } finally {
                bulkActionLoading.value = false;
            }
        };

        const handleBulkAddToList = async (listId) => {
            if (selectedSubscribers.value.length === 0) {
                ElNotification({ title: 'Error', message: 'No subscribers selected', type: 'error', duration: 3000, position: 'bottom-right' });
                return;
            }

            const listName = availableLists.value.find(l => l.id === listId)?.name || 'Unknown List';

            try {
                await ElMessageBox.confirm(
                    `Add ${selectedSubscribers.value.length} subscriber(s) to list "${listName}"?`,
                    'Confirm Bulk Action',
                    { confirmButtonText: 'Yes', cancelButtonText: 'No', type: 'warning' }
                );

                bulkActionLoading.value = true;
                const subscriberIds = selectedSubscribers.value.map(s => s.id);

                const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                    method: 'POST',
                    body: new URLSearchParams({
                        action: 'ccspmailer_admin_action',
                        admin_action: 'bulk_add_to_list_vue_bulkaction',
                        nonce: ccspmailer_admin.nonce,
                        subscriber_ids: JSON.stringify(subscriberIds),
                        list_id: listId
                    })
                });

                const data = await response.json();

                if (data.success) {
                    ElNotification({ title: 'Success', message: `Added ${data.data.added_count} subscriber(s) to list "${listName}"`, type: 'success', duration: 3000, position: 'bottom-right' });
                    selectedSubscribers.value = [];
                    await fetchSubscribers();
                } else {
                    ElNotification({ title: 'Error', message: data.data || 'Failed to add subscribers to list', type: 'error', duration: 3000, position: 'bottom-right' });
                }
            } catch (error) {
                if (error !== 'cancel') {
                    console.error('Error:', error);
                    ElNotification({ title: 'Error', message: 'An error occurred: ' + (error.message || error), type: 'error', duration: 3000, position: 'bottom-right' });
                }
            } finally {
                bulkActionLoading.value = false;
            }
        };

        const handleBulkAddTag = async (tagId) => {
            if (selectedSubscribers.value.length === 0) {
                ElNotification({ title: 'Error', message: 'No subscribers selected', type: 'error', duration: 3000, position: 'bottom-right' });
                return;
            }

            const tagName = availableTags.value.find(t => t.id === tagId)?.name || 'Unknown Tag';

            try {
                await ElMessageBox.confirm(
                    `Add tag "${tagName}" to ${selectedSubscribers.value.length} subscriber(s)?`,
                    'Confirm Bulk Action',
                    { confirmButtonText: 'Yes', cancelButtonText: 'No', type: 'warning' }
                );

                bulkActionLoading.value = true;
                const subscriberIds = selectedSubscribers.value.map(s => s.id);

                const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                    method: 'POST',
                    body: new URLSearchParams({
                        action: 'ccspmailer_admin_action',
                        admin_action: 'bulk_add_tag_vue_bulkaction',
                        nonce: ccspmailer_admin.nonce,
                        subscriber_ids: JSON.stringify(subscriberIds),
                        tag_id: tagId
                    })
                });

                const data = await response.json();

                if (data.success) {
                    ElNotification({ title: 'Success', message: `Added tag "${tagName}" to ${data.data.added_count} subscriber(s)`, type: 'success', duration: 3000, position: 'bottom-right' });
                    selectedSubscribers.value = [];
                    await fetchSubscribers();
                } else {
                    ElNotification({ title: 'Error', message: data.data || 'Failed to add tag', type: 'error', duration: 3000, position: 'bottom-right' });
                }
            } catch (error) {
                if (error !== 'cancel') {
                    console.error('Error:', error);
                    ElNotification({ title: 'Error', message: 'An error occurred: ' + (error.message || error), type: 'error', duration: 3000, position: 'bottom-right' });
                }
            } finally {
                bulkActionLoading.value = false;
            }
        };

        onMounted(() => {
            fetchStats();
            fetchSubscribers();
            fetchLists();
            fetchTags();
            fetchFilterOptions();

            const saved = localStorage.getItem('sbsmn_subscriber_columns');
            if (saved) {
                try {
                    const parsed = JSON.parse(saved);
                    Object.assign(visibleColumns, parsed);
                } catch (e) {
                    console.log('Could not parse saved columns');
                }
            }
        });

        return {
            loading,
            bulkDeleteLoading,
            showAddModal,
            showImportModal,
            showViewModal,
            searchQuery,
            filterDateRange,
            dateShortcuts,
            filterStatus,
            filterContactType,
            filterList,
            filterTag,
            filterCountry,
            filterLanguage,
            filterEngagementLevel,
            filterCompany,
            availableCountries,
            availableLanguages,
            availableCompanies,
            engagementLevels,
            selectedSubscribers,
            deletingId,
            viewingSubscriberId,
            editingSubscriber,
            subscribers,
            filteredSubscribers,
            paginatedSubscribers,
            pagination,
            availableLists,
            availableTags,
            visibleColumns,
            handleSearchDebounced,
            handleFilterChange,
            resetAllFilters,
            handlePageChange,
            handlePageSizeChange,
            handleSelectionChange,
            handleAddSubscriber,
            handleEditSubscriber,
            handleViewSubscriber,
            handleDeleteSubscriber,
            handleBulkDelete,
            handleBulkExport,
            handleSubscriberSaved,
            updateVisibleColumns,
            statusType,
            statusIcon,
            formatStatus,
            getStatusBgClass,
            getCountryFlag,
            getEngagementLevel,
            getEngagementColor,
            getEngagementRingClass,
            formatWpRole,
            getWpRoleIcon,
            getWpRoleBadgeClass,
            formatNoteType,
            formatDate,
            getTimeAgo,
            formatNumber,
            getInitials,
            showavatarimage,
            copyToClipboard,
            exportingAll,
            handleExportAllSubscribers,
            stats,
            statsCards,
            refreshing,
            handleRefresh,
            bulkActionLoading,
            handleBulkStatusChange,
            handleBulkContactTypeChange,
            handleBulkAddToList,
            handleBulkAddTag,
            showSubscriberDetailPage,
            selectedSubscriberId,
            handleRowClick,
            handleBackToList
        };
    }
};


// old legacy way working 
// const app = createApp({
//     template: '<SubscribersManager />',
//     components: { SubscribersManager }
// });

// app.use(ElementPlus, {
//     zIndex: 99999
// });

// const container = document.getElementById('ccspmailer-subscribers-vue-container');
// if (container) {
//     console.log('✅ Container found, mounting Vue app...');
//     app.mount(container);
//     console.log('✅ Vue app mounted successfully!');
// } else {
//     console.error('❌ CRITICAL: subscribers Vue container not found!');
// }


// old legacy way working 

// new spa way for both legacy and spa 

// Export the existing component for SPA lazy loading.
export default SubscribersManager;

// Preserve the legacy WordPress page behavior.
const container = document.getElementById('ccspmailer-subscribers-vue-container');

if (container) {
    const app = createApp({
        template: '<SubscribersManager />',
        components: { SubscribersManager }
    });

    app.use(ElementPlus, {
        zIndex: 99999
    });

    app.mount(container);

    console.log('✅ Subscribers legacy Vue app mounted successfully!');
}


// new spa way for both legacy and spa 