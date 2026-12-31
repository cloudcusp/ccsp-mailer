import {
  createApp,
  ref,
  reactive,
  computed,
  onMounted,
  watch,
  nextTick,
  onBeforeUnmount
} from "vue";
import ElementPlus, {
  ElNotification,
  ElLoading,
  ElMessage,
  ElMessageBox,
} from "element-plus";
import * as echarts from "echarts";

// Import child components (Adjust paths as necessary for your project structure)
import EmailEditorPane from "./components/emaileditorpane.js";
import EmailRecipientPane from "./components/emailrecipientpane.js";
import EmailSubjectPane from "./components/emailsubjectpane.js";


import CampaignReportsView from "./campsinglereport/normal/normcampcenter.js";



// free pro gating 
const CCSPNORM_SPA =
  typeof window !== "undefined" && window.CCSP_MAILER_SPA
    ? window.CCSP_MAILER_SPA
    : {};

function ccspNormHasProAccess() {
  return !!(CCSPNORM_SPA.freePro && CCSPNORM_SPA.freePro.hasProAccess);
}
// free pro gating


// ==========================================
// CONFIGURATION & DUMMY DATA BLOCK
// ==========================================

const USE_REAL_ANALYTICS_DATA = true; // Set to false for dummy data

// Consolidated Dummy Data for easy reference
const DUMMY_DATA = {
  campaign: {
    name: "Summer Sale Announcement 2024",
    status: "running",
    stats: {
      recipients: 15234,
      sent: 12400,
      pending: 2834,
      opens: 6200,
      clicks: 1800,
      bounced: 45,
      complaints: 2,
      unsubscribed: 12,
      openRate: 50.0,
      clickRate: 14.5,
    },
    lists: [
      { id: 1, name: "Newsletter" },
      { id: 2, name: "VIP" },
    ],
    tags: [{ id: 1, name: "Promo" }],
    completion: 85,
  },
  charts: {
    engagement: {
      xAxis: ["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"],
      sent: [1200, 1300, 1100, 1400, 1200, 800, 600],
      opens: [600, 780, 550, 840, 720, 400, 300],
      clicks: [120, 156, 110, 168, 144, 80, 60],
    },
    heatmap: (() => {
      const data = [];
      for (let i = 0; i < 7; i++)
        for (let j = 0; j < 24; j++)
          data.push([j, i, Math.floor(Math.random() * 100)]);
      return data;
    })(),
    devices: {
      devices: [
        { value: 1048, name: "Desktop" },
        { value: 735, name: "Mobile" },
        { value: 580, name: "Tablet" },
      ],
      countries: [
        { value: 450, name: "US", device: "Desktop" },
        { value: 320, name: "UK", device: "Desktop" },
        { value: 280, name: "DE", device: "Desktop" },
        { value: 380, name: "US", device: "Mobile" },
        { value: 215, name: "IN", device: "Mobile" },
        { value: 140, name: "BR", device: "Mobile" },
        { value: 280, name: "CA", device: "Tablet" },
        { value: 200, name: "AU", device: "Tablet" },
      ],
    },
    geo: [
      { country: "US", value: 45023 },
      { country: "UK", value: 23489 },
      { country: "CA", value: 18034 },
      { country: "AU", value: 12000 },
    ],
    indianCities: [
      {
        name: "Mumbai",
        coord: [72.8479, 19.076],
        opens: 8500,
        clicks: 2400,
        state: "Maharashtra",
      },
      {
        name: "Delhi",
        coord: [77.209, 28.7041],
        opens: 7200,
        clicks: 2100,
        state: "Delhi",
      },
      {
        name: "Bangalore",
        coord: [77.5946, 12.9716],
        opens: 6800,
        clicks: 1950,
        state: "Karnataka",
      },
      {
        name: "Hyderabad",
        coord: [78.4711, 17.385],
        opens: 5900,
        clicks: 1700,
        state: "Telangana",
      },
      {
        name: "Chennai",
        coord: [80.2707, 13.0827],
        opens: 5200,
        clicks: 1480,
        state: "Tamil Nadu",
      },
      {
        name: "Kolkata",
        coord: [88.3639, 22.5726],
        opens: 4800,
        clicks: 1380,
        state: "West Bengal",
      },
      {
        name: "Pune",
        coord: [73.8355, 18.5204],
        opens: 4200,
        clicks: 1220,
        state: "Maharashtra",
      },
      {
        name: "Ahmedabad",
        coord: [72.5714, 23.0225],
        opens: 3900,
        clicks: 1100,
        state: "Gujarat",
      },
      {
        name: "Jaipur",
        coord: [75.7873, 26.9124],
        opens: 3500,
        clicks: 1000,
        state: "Rajasthan",
      },
      {
        name: "Lucknow",
        coord: [80.9462, 26.8467],
        opens: 3100,
        clicks: 890,
        state: "Uttar Pradesh",
      },
      {
        name: "Chandigarh",
        coord: [76.7794, 30.7333],
        opens: 2800,
        clicks: 800,
        state: "Chandigarh",
      },
      {
        name: "Indore",
        coord: [75.8577, 22.7196],
        opens: 2400,
        clicks: 680,
        state: "Madhya Pradesh",
      },
      {
        name: "Kochi",
        coord: [76.2673, 9.9312],
        opens: 2100,
        clicks: 600,
        state: "Kerala",
      },
      {
        name: "Vadodara",
        coord: [73.1812, 22.3072],
        opens: 1900,
        clicks: 540,
        state: "Gujarat",
      },
      {
        name: "Gurgaon",
        coord: [77.0369, 28.4595],
        opens: 1700,
        clicks: 480,
        state: "Haryana",
      },
    ],
    worldMapEnhanced: [
      {
        name: "United States",
        coord: [-95.7129, 37.0902],
        opens: 45023,
        clicks: 12000,
        cities: [
          { name: "New York", opens: 12500, clicks: 3200 },
          { name: "Los Angeles", opens: 9800, clicks: 2400 },
          { name: "Chicago", opens: 7200, clicks: 1800 },
          { name: "Houston", opens: 6500, clicks: 1600 },
          { name: "Phoenix", opens: 5000, clicks: 1200 },
          { name: "Others", opens: 3926, clicks: 1200 },
        ],
      },
      {
        name: "United Kingdom",
        coord: [-3.436, 55.3781],
        opens: 23489,
        clicks: 8000,
        cities: [
          { name: "London", opens: 12500, clicks: 4200 },
          { name: "Manchester", opens: 4500, clicks: 1200 },
          { name: "Birmingham", opens: 3200, clicks: 900 },
          { name: "Leeds", opens: 2000, clicks: 500 },
          { name: "Others", opens: 1289, clicks: 1200 },
        ],
      },
      {
        name: "Canada",
        coord: [-106.3468, 56.1304],
        opens: 18034,
        clicks: 5000,
        cities: [
          { name: "Toronto", opens: 6500, clicks: 1800 },
          { name: "Vancouver", opens: 4200, clicks: 1100 },
          { name: "Montreal", opens: 3800, clicks: 1000 },
          { name: "Calgary", opens: 2200, clicks: 600 },
          { name: "Others", opens: 1334, clicks: 500 },
        ],
      },
      {
        name: "Australia",
        coord: [133.7751, -25.2744],
        opens: 12000,
        clicks: 3000,
        cities: [
          { name: "Sydney", opens: 4500, clicks: 1200 },
          { name: "Melbourne", opens: 3800, clicks: 1000 },
          { name: "Brisbane", opens: 2200, clicks: 500 },
          { name: "Perth", opens: 1500, clicks: 300 },
        ],
      },
      {
        name: "Germany",
        coord: [10.4515, 51.1657],
        opens: 9500,
        clicks: 2500,
        cities: [
          { name: "Berlin", opens: 3200, clicks: 900 },
          { name: "Munich", opens: 2400, clicks: 600 },
          { name: "Hamburg", opens: 2000, clicks: 500 },
          { name: "Cologne", opens: 1200, clicks: 300 },
          { name: "Others", opens: 700, clicks: 200 },
        ],
      },
      {
        name: "India",
        coord: [78.9629, 20.5937],
        opens: 35000,
        clicks: 9500,
        cities: [
          { name: "Mumbai", opens: 8500, clicks: 2400 },
          { name: "Delhi", opens: 7200, clicks: 2100 },
          { name: "Bangalore", opens: 6800, clicks: 1950 },
          { name: "Hyderabad", opens: 5900, clicks: 1700 },
          { name: "Chennai", opens: 5200, clicks: 1480 },
          { name: "Others", opens: 1400, clicks: 770 },
        ],
      },
    ],
    abVariantGeoDist: {
      innerSeries: [
        {
          value: 4500,
          name: 'Subject A: "Exclusive Offer Inside - Limited Time"',
          itemStyle: { color: "#3b82f6" },
          label: { position: "inner", fontSize: 11, fontWeight: "bold" },
        },
        {
          value: 3200,
          name: 'Subject B: "Don\'t Miss Out - New Updates"',
          itemStyle: { color: "#10b981" },
          label: { position: "inner", fontSize: 11, fontWeight: "bold" },
        },
        {
          value: 2100,
          name: 'Subject C: "Your Personal Recommendations"',
          itemStyle: { color: "#f59e0b" },
          label: { position: "inner", fontSize: 11, fontWeight: "bold" },
        },
      ],
      outerSeries: [
        {
          value: 1800,
          name: 'United States - Subject A: "Exclusive Offer Inside - Limited Time"',
          itemStyle: { color: "#3b82f6" },
          variant: 'Subject A: "Exclusive Offer Inside - Limited Time"',
          country: "United States",
          country_code: "US",
          percentage: 40.0,
        },
        {
          value: 1200,
          name: 'United Kingdom - Subject A: "Exclusive Offer Inside - Limited Time"',
          itemStyle: { color: "#3b82f6" },
          variant: 'Subject A: "Exclusive Offer Inside - Limited Time"',
          country: "United Kingdom",
          country_code: "GB",
          percentage: 26.7,
        },
        {
          value: 900,
          name: 'Canada - Subject A: "Exclusive Offer Inside - Limited Time"',
          itemStyle: { color: "#3b82f6" },
          variant: 'Subject A: "Exclusive Offer Inside - Limited Time"',
          country: "Canada",
          country_code: "CA",
          percentage: 20.0,
        },
        {
          value: 600,
          name: 'Australia - Subject A: "Exclusive Offer Inside - Limited Time"',
          itemStyle: { color: "#3b82f6" },
          variant: 'Subject A: "Exclusive Offer Inside - Limited Time"',
          country: "Australia",
          country_code: "AU",
          percentage: 13.3,
        },
        {
          value: 1400,
          name: 'United States - Subject B: "Don\'t Miss Out - New Updates"',
          itemStyle: { color: "#10b981" },
          variant: 'Subject B: "Don\'t Miss Out - New Updates"',
          country: "United States",
          country_code: "US",
          percentage: 43.75,
        },
        {
          value: 900,
          name: 'India - Subject B: "Don\'t Miss Out - New Updates"',
          itemStyle: { color: "#10b981" },
          variant: 'Subject B: "Don\'t Miss Out - New Updates"',
          country: "India",
          country_code: "IN",
          percentage: 28.1,
        },
        {
          value: 600,
          name: 'United Kingdom - Subject B: "Don\'t Miss Out - New Updates"',
          itemStyle: { color: "#10b981" },
          variant: 'Subject B: "Don\'t Miss Out - New Updates"',
          country: "United Kingdom",
          country_code: "GB",
          percentage: 18.75,
        },
        {
          value: 300,
          name: 'Germany - Subject B: "Don\'t Miss Out - New Updates"',
          itemStyle: { color: "#10b981" },
          variant: 'Subject B: "Don\'t Miss Out - New Updates"',
          country: "Germany",
          country_code: "DE",
          percentage: 9.4,
        },
        {
          value: 1050,
          name: 'France - Subject C: "Your Personal Recommendations"',
          itemStyle: { color: "#f59e0b" },
          variant: 'Subject C: "Your Personal Recommendations"',
          country: "France",
          country_code: "FR",
          percentage: 50.0,
        },
        {
          value: 525,
          name: 'Germany - Subject C: "Your Personal Recommendations"',
          itemStyle: { color: "#f59e0b" },
          variant: 'Subject C: "Your Personal Recommendations"',
          country: "Germany",
          country_code: "DE",
          percentage: 25.0,
        },
        {
          value: 350,
          name: 'Netherlands - Subject C: "Your Personal Recommendations"',
          itemStyle: { color: "#f59e0b" },
          variant: 'Subject C: "Your Personal Recommendations"',
          country: "Netherlands",
          country_code: "NL",
          percentage: 16.7,
        },
        {
          value: 175,
          name: 'Belgium - Subject C: "Your Personal Recommendations"',
          itemStyle: { color: "#f59e0b" },
          variant: 'Subject C: "Your Personal Recommendations"',
          country: "Belgium",
          country_code: "BE",
          percentage: 8.3,
        },
      ],
      legendData: [
        {
          name: 'Subject A: "Exclusive...',
          fullName: 'Subject A: "Exclusive Offer Inside - Limited Time"',
          value: 4500,
          opens: 1575,
          clicks: 405,
          delivered: 4500,
          color: "#3b82f6",
        },
        {
          name: "Subject B: \"Don't Miss Out...",
          fullName: 'Subject B: "Don\'t Miss Out - New Updates"',
          value: 3200,
          opens: 960,
          clicks: 256,
          delivered: 3200,
          color: "#10b981",
        },
        {
          name: 'Subject C: "Your Personal...',
          fullName: 'Subject C: "Your Personal Recommendations"',
          value: 2100,
          opens: 630,
          clicks: 147,
          delivered: 2100,
          color: "#f59e0b",
        },
      ],
      countryDataMap: {
        'United States - Subject A: "Exclusive Offer Inside - Limited Time"': {
          variant: 'Subject A: "Exclusive Offer Inside - Limited Time"',
          country: "United States",
          country_code: "US",
          opens: 630,
          clicks: 144,
          total: 1800,
          delivered: 1800,
          unique_subscribers: 1750,
          percentage: 40.0,
        },
        'United Kingdom - Subject A: "Exclusive Offer Inside - Limited Time"': {
          variant: 'Subject A: "Exclusive Offer Inside - Limited Time"',
          country: "United Kingdom",
          country_code: "GB",
          opens: 408,
          clicks: 96,
          total: 1200,
          delivered: 1200,
          unique_subscribers: 1180,
          percentage: 26.7,
        },
        'Canada - Subject A: "Exclusive Offer Inside - Limited Time"': {
          variant: 'Subject A: "Exclusive Offer Inside - Limited Time"',
          country: "Canada",
          country_code: "CA",
          opens: 315,
          clicks: 72,
          total: 900,
          delivered: 900,
          unique_subscribers: 880,
          percentage: 20.0,
        },
        'Australia - Subject A: "Exclusive Offer Inside - Limited Time"': {
          variant: 'Subject A: "Exclusive Offer Inside - Limited Time"',
          country: "Australia",
          country_code: "AU",
          opens: 222,
          clicks: 48,
          total: 600,
          delivered: 600,
          unique_subscribers: 590,
          percentage: 13.3,
        },
        'United States - Subject B: "Don\'t Miss Out - New Updates"': {
          variant: 'Subject B: "Don\'t Miss Out - New Updates"',
          country: "United States",
          country_code: "US",
          opens: 490,
          clicks: 98,
          total: 1400,
          delivered: 1400,
          unique_subscribers: 1350,
          percentage: 43.75,
        },
        'India - Subject B: "Don\'t Miss Out - New Updates"': {
          variant: 'Subject B: "Don\'t Miss Out - New Updates"',
          country: "India",
          country_code: "IN",
          opens: 270,
          clicks: 63,
          total: 900,
          delivered: 900,
          unique_subscribers: 870,
          percentage: 28.1,
        },
        'United Kingdom - Subject B: "Don\'t Miss Out - New Updates"': {
          variant: 'Subject B: "Don\'t Miss Out - New Updates"',
          country: "United Kingdom",
          country_code: "GB",
          opens: 180,
          clicks: 36,
          total: 600,
          delivered: 600,
          unique_subscribers: 580,
          percentage: 18.75,
        },
        'Germany - Subject B: "Don\'t Miss Out - New Updates"': {
          variant: 'Subject B: "Don\'t Miss Out - New Updates"',
          country: "Germany",
          country_code: "DE",
          opens: 90,
          clicks: 12,
          total: 300,
          delivered: 300,
          unique_subscribers: 290,
          percentage: 9.4,
        },
        'France - Subject C: "Your Personal Recommendations"': {
          variant: 'Subject C: "Your Personal Recommendations"',
          country: "France",
          country_code: "FR",
          opens: 315,
          clicks: 84,
          total: 1050,
          delivered: 1050,
          unique_subscribers: 1000,
          percentage: 50.0,
        },
        'Germany - Subject C: "Your Personal Recommendations"': {
          variant: 'Subject C: "Your Personal Recommendations"',
          country: "Germany",
          country_code: "DE",
          opens: 157,
          clicks: 42,
          total: 525,
          delivered: 525,
          unique_subscribers: 500,
          percentage: 25.0,
        },
        'Netherlands - Subject C: "Your Personal Recommendations"': {
          variant: 'Subject C: "Your Personal Recommendations"',
          country: "Netherlands",
          country_code: "NL",
          opens: 105,
          clicks: 28,
          total: 350,
          delivered: 350,
          unique_subscribers: 330,
          percentage: 16.7,
        },
        'Belgium - Subject C: "Your Personal Recommendations"': {
          variant: 'Subject C: "Your Personal Recommendations"',
          country: "Belgium",
          country_code: "BE",
          opens: 52,
          clicks: 14,
          total: 175,
          delivered: 175,
          unique_subscribers: 165,
          percentage: 8.3,
        },
      },
      cityChartData: {
        yAxis: [
          "New York",
          "Los Angeles",
          "Chicago",
          "Houston",
          "Phoenix",
          "Philadelphia",
          "San Antonio",
          "San Diego",
          "Dallas",
          "San Jose",
          "London",
          "Toronto",
        ],
        series: [
          {
            name: 'Subject A: "Exclusive...',
            type: "bar",
            data: [420, 320, 280, 210, 180, 150, 140, 130, 120, 100, 180, 110],
            itemStyle: { color: "#3b82f6" },
            label: {
              position: "right",
              show: true,
              fontSize: 11,
              fontWeight: "bold",
            },
            barGap: "50%",
            barCategoryGap: "20%",
            borderRadius: [0, 4, 4, 0],
            emphasis: {
              focus: "series",
              itemStyle: {
                opacity: 1,
                shadowBlur: 10,
                shadowColor: "rgba(0, 0, 0, 0.2)",
              },
            },
          },
          {
            name: "Subject B: \"Don't Miss Out...",
            type: "bar",
            data: [320, 240, 200, 180, 140, 120, 110, 100, 95, 85, 140, 95],
            itemStyle: { color: "#10b981" },
            label: {
              position: "right",
              show: true,
              fontSize: 11,
              fontWeight: "bold",
            },
            barGap: "50%",
            barCategoryGap: "20%",
            borderRadius: [0, 4, 4, 0],
            emphasis: {
              focus: "series",
              itemStyle: {
                opacity: 1,
                shadowBlur: 10,
                shadowColor: "rgba(0, 0, 0, 0.2)",
              },
            },
          },
          {
            name: 'Subject C: "Your Personal...',
            type: "bar",
            data: [210, 160, 140, 120, 100, 90, 80, 75, 70, 60, 110, 70],
            itemStyle: { color: "#f59e0b" },
            label: {
              position: "right",
              show: true,
              fontSize: 11,
              fontWeight: "bold",
            },
            barGap: "50%",
            barCategoryGap: "20%",
            borderRadius: [0, 4, 4, 0],
            emphasis: {
              focus: "series",
              itemStyle: {
                opacity: 1,
                shadowBlur: 10,
                shadowColor: "rgba(0, 0, 0, 0.2)",
              },
            },
          },
        ],
        totalCities: 12,
      },
      summary: {
        total_variants: 3,
        total_interactions: 9800,
        top_variant: 'Subject A: "Exclusive Offer Inside - Limited Time"',
        top_variant_interactions: 4500,
      },
      metric_type: "cumulative",
    },
    clients: [
      { value: 450, name: "Gmail" },
      { value: 320, name: "Apple Mail" },
      { value: 280, name: "Outlook" },
      { value: 200, name: "Yahoo" },
    ],
  },
  activity: [
    {
      id: 1,
      time: "2024-01-12 08:30",
      type: "Open",
      action: "Opened",
      email: "john@example.com",
      subscriber_name: "John Doe",
      detail: "Chrome on Windows",
      ip: "192.168.1.1",
      city: "New York",
      country: "US",
      device_type: "Desktop",
      device_icon: "fas fa-desktop",
      status: "success",
      metadata: { ua: "Chrome", location: "New York" },
    },
    {
      id: 2,
      time: "2024-01-12 08:25",
      type: "Click",
      action: "Clicked",
      email: "jane@example.com",
      subscriber_name: "Jane Smith",
      detail: 'Clicked "Buy Now"',
      ip: "10.0.0.1",
      city: "London",
      country: "UK",
      device_type: "Mobile",
      device_icon: "fas fa-mobile-alt",
      status: "success",
      metadata: { url: "https://example.com" },
    },
  ],
  recipients: [
    {
      id: 1,
      name: "John Doe",
      email: "john@example.com",
      status: "Sent",
      statusClass: "success",
      sent_time: "2024-01-12 08:00",
      opens: 2,
      clicks: 1,
      last_activity: "Clicked: Jan 12",
    },
    {
      id: 2,
      name: "Jane Smith",
      email: "jane@example.com",
      status: "Sent",
      statusClass: "success",
      sent_time: "2024-01-12 08:00",
      opens: 0,
      clicks: 0,
      last_activity: "opened: Jan 12",
    },
  ],
  template: {
    name: "Summer Promo",
    subject: "50% Off!",
    preheader: "Limited time.",
    html: '<div style="padding:20px;text-align:center;"><h1>Summer Sale</h1><p>50% Off</p></div>',
  },
};

/**
 * Campaign Builder Drawer Component (The Wizard)
 */
/**
 * Campaign Builder Drawer Component (The Wizard) — Beautified Edition
 * Prefix: cp_nor_
 * Features: Bento grid layout, dark mode support, tooltips, badges, child component destruction fix
 */
// import { ref, reactive, computed, onMounted, onBeforeUnmount, watch, nextTick } from "vue";
// import { ElNotification, ElLoading, ElMessage, ElMessageBox } from "element-plus";


/**
 * Campaign Builder Drawer Component (The Wizard) — Beautified Edition
 * Prefix: cp_nor_
 * Features: Bento grid layout, dark mode support, tooltips, badges, collapsible sidebar, dynamic logo, child component destruction fix
 */
const CampaignBuilderDrawer = {
  template: `
    <el-drawer
        v-model="visible"
        :before-close="handleClose"
        direction="rtl"
        size="100%"
        :destroy-on-close="true"
        :show-close="false"
        class="cp_nor_drawer"
    >
        <!-- ============ HEADER BAR ============ -->
        <template #header>
            <div class="cp_nor_header_bar">
                <img v-if="logoUrl" :src="logoUrl" alt="Logo" class="cp_nor_logo" />
                <div class="cp_nor_header_left">
                    <h2 class="cp_nor_page_title">
                        <span class="cp_nor_title_icon"><i class="fas fa-paper-plane"></i></span>
                        <el-tooltip content="Campaign Builder Wizard — configure and send your email campaign step by step. All changes are synced in real-time." placement="bottom">
                            <span>{{ wizardData.name || 'New Campaign' }}</span>
                        </el-tooltip>
                    </h2>
                    <div class="cp_nor_page_meta">
                        <el-tooltip v-if="wizardData.status === 'completed'" :content="'Sent : ' + formatDate(wizardData.sent_at) + 'Check reports!!'" placement="bottom">
                            <el-tag type="success" effect="dark" size="small" >
                                <i class="fas fa-check-circle"></i> Sent
                            </el-tag>
                        </el-tooltip>
                        <el-tooltip v-if="wizardData.status === 'processing'" :content="'Processing Campaign Check Reports!!'" placement="bottom">
                            <el-tag type="danger" effect="dark" size="small">
                                <i class="fas fa-check-circle"></i> Processing
                            </el-tag>
                        </el-tooltip>
                        <el-tooltip v-else :content="isInitialLoading ? 'Loading campaign data from server...' : 'Campaign is in draft mode — not yet sent'" placement="bottom">
                            <el-tag type="info" effect="plain" size="small">
                                <i :class="isInitialLoading ? 'fas fa-spinner fa-spin' : 'fas fa-file-alt'"></i>
                                {{ isInitialLoading ? 'Loading...' : 'Draft' }}
                            </el-tag>
                        </el-tooltip>
                        <el-tooltip :content="'You are on step ' + (currentStep + 1) + ' of ' + steps.length + ': ' + steps[currentStep].title" placement="bottom">
                            <el-tag type="primary" effect="plain" size="small">
                                <i class="fas fa-list-ol"></i> Step {{ currentStep + 1 }} / {{ steps.length }}
                            </el-tag>
                        </el-tooltip>
                        <el-tooltip v-if="wizardData.id" :content="'Internal Campaign ID: ' + wizardData.id" placement="bottom">
                            <el-tag type="warning" effect="plain" size="small">
                                <i class="fas fa-hashtag"></i> {{ wizardData.id }}
                            </el-tag>
                        </el-tooltip>
                    </div>
                </div>
                <div class="cp_nor_header_right">
                    <el-tooltip content="Save current progress as a draft. You can return later to continue editing." placement="bottom">
                        <el-button
                            size="default"
                            type="primary"
                            @click="saveDraft"
                            :loading="savingDraft"
                            :disabled="!wizardData.name || isInitialLoading"
                        >
                            <i class="fas fa-save"></i> Save Draft
                        </el-button>
                    </el-tooltip>
                    <el-tooltip content="Close the campaign builder" placement="bottom">
                        <el-button size="default" @click="handleClose" class="cp_nor_btn_ghost">
                            <i class="fas fa-times"></i> Close
                        </el-button>
                    </el-tooltip>
                </div>
            </div>
        </template>

        <!-- ============ LOADING STATE ============ -->
        <div v-if="isInitialLoading" class="cp_nor_loading_wrap">
            <div class="cp_nor_bento_grid">
                <el-skeleton :rows="6" animated class="cp_nor_skel_chart cp_nor_span_8" />
                <el-skeleton :rows="4" animated class="cp_nor_skel_chart cp_nor_span_4" />
                <el-skeleton :rows="4" animated class="cp_nor_skel_chart cp_nor_span_4" />
                <el-skeleton :rows="4" animated class="cp_nor_skel_chart cp_nor_span_4" />
                <el-skeleton :rows="4" animated class="cp_nor_skel_chart cp_nor_span_4" />
            </div>
        </div>

        <!-- ============ WIZARD BODY ============ -->
        <div v-if="!isInitialLoading" class="cp_nor_wizard_body">

            <!-- ===== SIDEBAR ===== -->
            <aside class="cp_nor_sidebar" :class="{ 'is-collapsed': isSidebarCollapsed }">
                
                <div class="cp_nor_sidebar_header">
                    <span class="cp_nor_sidebar_header_text" v-if="!isSidebarCollapsed">Campaign Steps</span>
                    <el-tooltip :content="isSidebarCollapsed ? 'Expand Navigation' : 'Collapse Navigation'" placement="right">
                        <el-button class="cp_nor_sidebar_toggle" circle size="small" @click="isSidebarCollapsed = !isSidebarCollapsed">
                            <i :class="isSidebarCollapsed ? 'fas fa-chevron-right' : 'fas fa-chevron-left'"></i>
                        </el-button>
                    </el-tooltip>
                </div>

                <div class="cp_nor_steps_nav">
                    <div
                        v-for="(step, index) in steps"
                        :key="index"
                        class="cp_nor_step_item"
                        :class="{
                            'is-active': currentStep === index,
                            'is-completed': currentStep > index,
                            'is-disabled': !canProceed(index)
                        }"
                        @click="goToStep(index)"
                    >
                        <el-tooltip :content="step.title + ' - ' + step.desc" placement="right" :disabled="!isSidebarCollapsed">
                            <div class="cp_nor_step_inner">
                                <div class="cp_nor_step_num">
                                    <i v-if="currentStep > index" class="fas fa-check"></i>
                                    <span v-else>{{ index + 1 }}</span>
                                </div>
                                <div class="cp_nor_step_info">
                                    <span class="cp_nor_step_title">{{ step.title }}</span>
                                    <span class="cp_nor_step_desc">{{ step.desc }}</span>
                                </div>
                                <i v-if="currentStep === index" class="fas fa-chevron-right cp_nor_step_arrow"></i>
                            </div>
                        </el-tooltip>
                    </div>
                </div>

                <div class="cp_nor_sidebar_footer">
                    <!-- Collapsed Progress Circle -->
                    <div v-if="isSidebarCollapsed" class="cp_nor_progress_circle_wrap">
                        <el-progress type="circle" :percentage="Math.round((currentStep + 1) / steps.length * 100)" :width="60" :stroke-width="5"></el-progress>
                    </div>
                    <!-- Expanded Progress Bar -->
                    <div v-else class="cp_nor_step_progress">
                        <div class="cp_nor_progress_bar">
                            <div class="cp_nor_progress_fill" :style="{ width: ((currentStep + 1) / steps.length * 100) + '%' }"></div>
                        </div>
                        <span class="cp_nor_progress_text">{{ Math.round((currentStep + 1) / steps.length * 100) }}% Complete</span>
                    </div>

                    <div class="cp_nor_nav_buttons">
                        <template v-if="isSidebarCollapsed">
                            <el-tooltip content="Previous Step" placement="right">
                                <el-button @click="prevStep" :disabled="currentStep === 0" circle size="default">
                                    <i class="fas fa-chevron-left"></i>
                                </el-button>
                            </el-tooltip>

                            <el-tooltip v-if="currentStep < steps.length - 1" content="Next Step" placement="right">
                                <el-button type="primary" @click="nextStep" circle size="default">
                                    <i class="fas fa-chevron-right"></i>
                                </el-button>
                            </el-tooltip>

                            <el-tooltip v-if="currentStep === steps.length - 1" content="Complete Campaign" placement="right">
                                <el-button type="success" @click="confirmSendCampaign" :loading="sending" circle size="default">
                                    <i class="fas fa-paper-plane"></i>
                                </el-button>
                            </el-tooltip>
                        </template>
                        <template v-else>
                            <el-button @click="prevStep" :disabled="currentStep === 0" size="default">
                                <i class="fas fa-chevron-left"></i> Previous
                            </el-button>
                            <el-button v-if="currentStep < steps.length - 1" type="primary" @click="nextStep" size="default">
                                Next <i class="fas fa-chevron-right"></i>
                            </el-button>
                            <el-button v-if="currentStep === steps.length - 1" type="success" @click="confirmSendCampaign" :loading="sending" size="default">
                                <i class="fas fa-paper-plane"></i> Complete
                            </el-button>
                        </template>
                    </div>
                </div>
            </aside>

            <!-- ===== MAIN CONTENT ===== -->
            <main class="cp_nor_main_content">

                <!-- ====================================================== -->
                <!-- ===== STEP 1: BASIC SETTINGS ========================= -->
                <!-- ====================================================== -->
                <div v-show="currentStep === 0" class="cp_nor_step_content">
                    <div class="cp_nor_step_header">
                        <h3 class="cp_nor_step_heading">
                            <i class="fas fa-cog"></i> Basic Settings
                        </h3>
                        <p class="cp_nor_step_subtitle">Configure the fundamental details of your campaign — name, type, and description. These details identify your campaign across the platform.</p>
                    </div>

                    <div class="cp_nor_bento_grid">
                        <!-- Main Form -->
                        <el-card shadow="never" class="cp_nor_card cp_nor_span_8">
                            <template #header>
                                <div class="cp_nor_card_header">
                                    <span class="cp_nor_card_title">
                                        <i class="fas fa-id-card"></i> Campaign Identity
                                    </span>
                                    <el-tooltip content="These details identify your campaign in the dashboard, reports, and analytics. The campaign name is required to proceed." placement="top">
                                        <i class="fas fa-info-circle cp_nor_info_icon"></i>
                                    </el-tooltip>
                                </div>
                            </template>
                            <el-form :model="wizardData" label-position="top" class="cp_nor_form">
                                <div class="cp_nor_form_group">
                                    <label class="cp_nor_form_label">
                                        Campaign Name <span class="cp_nor_required">*</span>
                                        <el-tooltip content="A descriptive name for this campaign. Use a naming convention like 'Monthly Newsletter — June 2024' for easy identification in reports." placement="top">
                                            <i class="fas fa-info-circle cp_nor_form_tip"></i>
                                        </el-tooltip>
                                    </label>
                                    <el-input
                                        v-model="wizardData.name"
                                        placeholder="e.g. Summer Sale 2024 — Welcome Series"
                                        @input="syncToGlobal"
                                        size="large"
                                        maxlength="120"
                                        show-word-limit
                                    >
                                        <template #prepend><i class="fas fa-tag"></i></template>
                                    </el-input>
                                </div>
                                <div class="cp_nor_form_group">
                                    <label class="cp_nor_form_label">
                                        Description
                                        <el-tooltip content="Internal note describing the campaign purpose, goal, and target audience. Not visible to recipients. Helps team members understand the campaign context." placement="top">
                                            <i class="fas fa-info-circle cp_nor_form_tip"></i>
                                        </el-tooltip>
                                    </label>
                                    <el-input
                                        type="textarea"
                                        v-model="wizardData.description"
                                        :rows="4"
                                        placeholder="Briefly describe what this campaign is about, its goal, and target audience..."
                                        @input="syncToGlobal"
                                    />
                                </div>
                                <div class="cp_nor_form_group">
                                    <label class="cp_nor_form_label">
                                        Email Type
                                        <el-tooltip content="Selecting the correct email type affects tracking, compliance, and deliverability. Choose the type that best matches your campaign content." placement="top">
                                            <i class="fas fa-info-circle cp_nor_form_tip"></i>
                                        </el-tooltip>
                                    </label>
                                    <el-select v-model="wizardData.email_types" @change="syncToGlobal" class="cp_nor_full_width" size="large">
                                        <el-option label="Newsletter" value="newsletter"></el-option>
                                        <el-option label="Promotional" value="promotional"></el-option>
                                        <el-option label="Transactional" value="transactional"></el-option>
                                    </el-select>
                                </div>
                            </el-form>
                        </el-card>

                        <!-- Quick Tips -->
                        <el-card shadow="never" class="cp_nor_card cp_nor_span_4">
                            <template #header>
                                <div class="cp_nor_card_header">
                                    <span class="cp_nor_card_title">
                                        <i class="fas fa-lightbulb"></i> Quick Tips
                                    </span>
                                </div>
                            </template>
                            <div class="cp_nor_tips_list">
                                <div class="cp_nor_tip_item">
                                    <i class="fas fa-lightbulb"></i>
                                    <span>Use descriptive, unique names that include the campaign purpose and date for easy identification.</span>
                                </div>
                                <div class="cp_nor_tip_item">
                                    <i class="fas fa-tag"></i>
                                    <span>Add a clear description to help team members understand the campaign goal and context.</span>
                                </div>
                                <div class="cp_nor_tip_item">
                                    <i class="fas fa-bullseye"></i>
                                    <span>Choose the correct email type — it affects tracking, compliance, and deliverability.</span>
                                </div>
                                <div class="cp_nor_tip_item">
                                    <i class="fas fa-save"></i>
                                    <span>Use "Save Draft" frequently to persist your progress to the server.</span>
                                </div>
                            </div>
                        </el-card>

                        <!-- Pre-flight Checklist -->
                        <el-card shadow="never" class="cp_nor_card cp_nor_span_4">
                            <template #header>
                                <div class="cp_nor_card_header">
                                    <span class="cp_nor_card_title">
                                        <i class="fas fa-clipboard-check"></i> Pre-flight Checklist
                                    </span>
                                </div>
                            </template>
                            <div class="cp_nor_checklist">
                                <div class="cp_nor_check_item">
                                    <div class="cp_nor_check_icon" :class="wizardData.name ? 'ok' : 'bad'">
                                        <i :class="wizardData.name ? 'fas fa-check' : 'far fa-circle'"></i>
                                    </div>
                                    <span class="cp_nor_check_label">Campaign name set</span>
                                </div>
                                <div class="cp_nor_check_item">
                                    <div class="cp_nor_check_icon" :class="wizardData.email_content ? 'ok' : 'bad'">
                                        <i :class="wizardData.email_content ? 'fas fa-check' : 'far fa-circle'"></i>
                                    </div>
                                    <span class="cp_nor_check_label">Email content ready</span>
                                </div>
                                <div class="cp_nor_check_item">
                                    <div class="cp_nor_check_icon" :class="wizardData.subjects[0]?.text ? 'ok' : 'bad'">
                                        <i :class="wizardData.subjects[0]?.text ? 'fas fa-check' : 'far fa-circle'"></i>
                                    </div>
                                    <span class="cp_nor_check_label">Subject line written</span>
                                </div>
                                <div class="cp_nor_check_item">
                                    <div class="cp_nor_check_icon" :class="(wizardData.recipient_filter?.coverage || 0) > 0 ? 'ok' : 'bad'">
                                        <i :class="(wizardData.recipient_filter?.coverage || 0) > 0 ? 'fas fa-check' : 'far fa-circle'"></i>
                                    </div>
                                    <span class="cp_nor_check_label">Recipients selected</span>
                                </div>
                            </div>
                            <div class="cp_nor_system_info">
                                <div class="cp_nor_info_item">
                                    <span class="cp_nor_info_label">Campaign ID</span>
                                    <span class="cp_nor_info_value">{{ wizardData.id || '—' }}</span>
                                </div>
                                <div class="cp_nor_info_item">
                                    <span class="cp_nor_info_label">Status</span>
                                    <span class="cp_nor_info_value">{{ wizardData.status || 'draft' }}</span>
                                </div>
                            </div>
                        </el-card>
                    </div>
                </div>

                <!-- ====================================================== -->
                <!-- ===== STEP 2: EMAIL COMPOSER ========================= -->
                <!-- ====================================================== -->
                <div v-show="currentStep === 1" class="cp_nor_step_content">
                    <div class="cp_nor_step_header">
                        <h3 class="cp_nor_step_heading">
                            <i class="fas fa-edit"></i> Email Composer
                        </h3>
                        <p class="cp_nor_step_subtitle">Design your email content using the visual editor. Toggle global header and footer inclusion for brand consistency.</p>
                    </div>

                    <div class="cp_nor_bento_grid">
                        <el-card shadow="never" class="cp_nor_card cp_nor_span_12">
                            <template #header>
                                <div class="cp_nor_card_header">
                                    <span class="cp_nor_card_title">
                                        <i class="fas fa-code"></i> Composer Settings
                                    </span>
                                    <div class="cp_nor_composer_toggles">
                                        <el-tooltip content="Include the global header (configured in settings) at the top of your email. Recommended for brand consistency." placement="top">
                                            <el-checkbox v-model="wizardData.settings.keep_global_header" @change="syncToGlobal">
                                                <i class="fas fa-heading"></i> Global Header
                                            </el-checkbox>
                                        </el-tooltip>
                                        <el-tooltip content="Include the global footer (configured in settings) at the bottom of your email. Contains unsubscribe link and company info — required for compliance." placement="top">
                                            <el-checkbox v-model="wizardData.settings.keep_global_footer" @change="syncToGlobal">
                                                <i class="fas fa-text-height"></i> Global Footer
                                            </el-checkbox>
                                        </el-tooltip>
                                    </div>
                                </div>
                            </template>
                            <div class="cp_nor_editor_wrap">
                                <EmailEditorPane
                                    v-model="wizardData.email_content"
                                    :key="'cp_nor_editor_' + componentKey"
                                    editor-id="campaign-normal-tinymce-editor"
                                    :editor-height="950"
                                    :keep-global-header="wizardData.settings.keep_global_header"
                                    :keep-global-footer="wizardData.settings.keep_global_footer"
                                    @update:modelValue="syncToGlobal"
                                />
                            </div>
                        </el-card>
                    </div>
                </div>

                <!-- ====================================================== -->
                <!-- ===== STEP 3: SUBJECT & TRACKING ===================== -->
                <!-- ====================================================== -->
                <div v-show="currentStep === 2" class="cp_nor_step_content">
                    <div class="cp_nor_step_header">
                        <h3 class="cp_nor_step_heading">
                            <i class="fas fa-envelope"></i> Subject & Tracking
                        </h3>
                        <p class="cp_nor_step_subtitle">Configure subject lines (supports A/B testing), preheader text, sender identity, UTM parameters, and engagement tracking.</p>
                    </div>

                    <div class="cp_nor_bento_grid">
                        <el-card shadow="never" class="cp_nor_card cp_nor_span_12">
                            <template #header>
                                <div class="cp_nor_card_header">
                                    <span class="cp_nor_card_title">
                                        <i class="fas fa-envelope-open-text"></i> Subject, Sender & Tracking Configuration
                                    </span>
                                </div>
                            </template>
                            <EmailSubjectPane
                                :initialData="subjectPaneData"  
                                @update:data="updateSubjectPaneData"
                                ref="emailSubjectPaneRef"
                                :key="'cp_nor_subject_' + componentKey"
                            />
                        </el-card>
                    </div>
                </div>

                <!-- ====================================================== -->
                <!-- ===== STEP 4: RECIPIENTS ============================= -->
                <!-- ====================================================== -->
                <div v-show="currentStep === 3" class="cp_nor_step_content">
                    <div class="cp_nor_step_header">
                        <h3 class="cp_nor_step_heading">
                            <i class="fas fa-users"></i> Select Recipients
                        </h3>
                        <p class="cp_nor_step_subtitle">Choose which contacts will receive this campaign using lists, tags, segments, and advanced filters. The audience estimate updates in real-time.</p>
                    </div>

                    <div class="cp_nor_bento_grid">
                        <el-card shadow="never" class="cp_nor_card cp_nor_span_12">
                            <template #header>
                                <div class="cp_nor_card_header">
                                    <span class="cp_nor_card_title">
                                        <i class="fas fa-filter"></i> Recipient Filter
                                    </span>
                                </div>
                            </template>
                            <EmailRecipientPane
                                v-model="wizardData.recipient_filter"
                                @change="handleRecipientFilterChange"
                                :key="'cp_nor_recipient_' + componentKey"
                            />
                        </el-card>

                        <!-- Audience Estimate Stats -->
                        <el-card shadow="never" class="cp_nor_card cp_nor_span_12" style="display:none;">
                            <template #header>
                                <div class="cp_nor_card_header">
                                    <span class="cp_nor_card_title">
                                        <i class="fas fa-chart-bar"></i> Audience Estimate
                                    </span>
                                </div>
                            </template>
                            <div class="cp_nor_stats_grid">
                                <div class="cp_nor_stat_item">
                                    <div class="cp_nor_stat_icon" style="background: rgba(99,102,241,0.1); color: #6366f1;">
                                        <i class="fas fa-users"></i>
                                    </div>
                                    <div class="cp_nor_stat_info">
                                        <span class="cp_nor_stat_value">{{ formatNumber(estimatedContactsData.estimated_contacts) }}</span>
                                        <span class="cp_nor_stat_label">Estimated Recipients</span>
                                    </div>
                                </div>
                                <div class="cp_nor_stat_item">
                                    <div class="cp_nor_stat_icon" style="background: rgba(34,197,94,0.1); color: #22c55e;">
                                        <i class="fas fa-address-book"></i>
                                    </div>
                                    <div class="cp_nor_stat_info">
                                        <span class="cp_nor_stat_value">{{ formatNumber(estimatedContactsData.total_active) }}</span>
                                        <span class="cp_nor_stat_label">Total Active</span>
                                    </div>
                                </div>
                                <div class="cp_nor_stat_item">
                                    <div class="cp_nor_stat_icon" style="background: rgba(6,182,212,0.1); color: #06b6d4;">
                                        <i class="fas fa-percentage"></i>
                                    </div>
                                    <div class="cp_nor_stat_info">
                                        <span class="cp_nor_stat_value">{{ estimatedContactsData.percentage || 0 }}%</span>
                                        <span class="cp_nor_stat_label">Coverage</span>
                                    </div>
                                </div>
                                <div class="cp_nor_stat_item">
                                    <div class="cp_nor_stat_icon" style="background: rgba(245,158,11,0.1); color: #f59e0b;">
                                        <i class="fas fa-user-plus"></i>
                                    </div>
                                    <div class="cp_nor_stat_info">
                                        <span class="cp_nor_stat_value">{{ formatNumber(estimatedContactsData.included_count) }}</span>
                                        <span class="cp_nor_stat_label">Included</span>
                                    </div>
                                </div>
                                <div class="cp_nor_stat_item">
                                    <div class="cp_nor_stat_icon" style="background: rgba(244,63,94,0.1); color: #f43f5e;">
                                        <i class="fas fa-user-minus"></i>
                                    </div>
                                    <div class="cp_nor_stat_info">
                                        <span class="cp_nor_stat_value">{{ formatNumber(estimatedContactsData.excluded_count) }}</span>
                                        <span class="cp_nor_stat_label">Excluded</span>
                                    </div>
                                </div>
                            </div>
                        </el-card>
                    </div>
                </div>
               
                <!-- ====================================================== -->
                <!-- ===== STEP 5: REVIEW & SEND ========================== -->
                <!-- ====================================================== -->
                <div v-show="currentStep === 4" class="cp_nor_step_content">
                    <div class="cp_nor_step_header">
                        <h3 class="cp_nor_step_heading">
                            <i class="fas fa-paper-plane"></i> Review & Send
                        </h3>
                        <p class="cp_nor_step_subtitle">Review your campaign details, choose delivery options, and send or schedule your campaign. Double-check everything before finalizing.</p>
                    </div>

                    <div class="cp_nor_bento_grid">
                        <!-- Review Summary -->
                        <el-card shadow="never" class="cp_nor_card cp_nor_span_8">
                            <template #header>
                                <div class="cp_nor_card_header">
                                    <span class="cp_nor_card_title">
                                        <i class="fas fa-clipboard-list"></i> Campaign Summary
                                    </span>
                                </div>
                            </template>
                            <el-descriptions :column="1" border size="default" class="cp_nor_review_desc">
                                <el-descriptions-item label="Recipients">{{ wizardData.recipient_filter.coverage }} % contacts selected</el-descriptions-item>
                                <el-descriptions-item label="Subject">{{ wizardData.subjects[0]?.text }}</el-descriptions-item>
                                <el-descriptions-item label="Preheader">{{ wizardData.pre_header }}</el-descriptions-item>
                            </el-descriptions>

                            <el-divider content-position="left">
                                <span class="cp_nor_divider_text">Delivery Optimization</span>
                            </el-divider>
                            <div class="cp_nor_toggle_box">
                                <div class="cp_nor_toggle_info">
                                    <span class="cp_nor_toggle_label">Send Time Optimization</span>
                                    <span class="cp_nor_toggle_desc">Deliver at the optimal time for each recipient based on past engagement</span>
                                </div>
                                <el-checkbox v-model="wizardData.settings.send_time_optimization" @change="syncToGlobal"></el-checkbox>
                            </div>
                        </el-card>

                        <!-- Schedule Options -->
                        <el-card shadow="never" class="cp_nor_card cp_nor_span_4">
                            <template #header>
                                <div class="cp_nor_card_header">
                                    <span class="cp_nor_card_title">
                                        <i class="fas fa-clock"></i> Schedule
                                    </span>
                                </div>
                            </template>
                            <div class="cp_nor_schedule_options">
                                <el-radio-group v-model="wizardData.schedule_type" @change="syncToGlobal" class="cp_nor_schedule_radio">
                                    <el-radio label="immediate" border>Send Immediately</el-radio>
                                    <el-radio label="schedule" border>Schedule</el-radio>
                                </el-radio-group>

                                <div v-if="wizardData.schedule_type === 'schedule'" class="cp_nor_schedule_input">
                                    <el-date-picker
                                        v-model="wizardData.schedule_time"
                                        type="datetime"
                                        placeholder="Select date and time"
                                        @change="syncToGlobal"
                                        class="cp_nor_full_width"
                                        size="large"
                                    />
                                </div>
                            </div>

                            <div class="cp_nor_card_footer">
                                <el-button
                                    type="primary"
                                    size="large"
                                    @click="confirmSendCampaign"
                                    :loading="sending"
                                    class="cp_nor_full_width"
                                >
                                    <i class="fas fa-paper-plane"></i>
                                    {{ wizardData.schedule_type === 'immediate' ? 'Send Campaign Now' : 'Schedule Campaign' }}
                                </el-button>
                            </div>
                        </el-card>

                        <!-- Email Preview -->
                        <el-card shadow="never" class="cp_nor_card cp_nor_span_12">
                            <template #header>
                                <div class="cp_nor_card_header">
                                    <span class="cp_nor_card_title">
                                        <i class="fas fa-eye"></i> Email Preview
                                    </span>
                                    <div class="cp_nor_preview_modes">
                                        <el-button-group>
                                            <el-tooltip content="Desktop preview" placement="top">
                                                <el-button size="small" :type="previewMode === 'desktop' ? 'primary' : ''" @click="previewMode='desktop'">
                                                    <i class="fas fa-desktop"></i>
                                                </el-button>
                                            </el-tooltip>
                                            <el-tooltip content="Tablet preview" placement="top">
                                                <el-button size="small" :type="previewMode === 'tablet' ? 'primary' : ''" @click="previewMode='tablet'">
                                                    <i class="fas fa-tablet-alt"></i>
                                                </el-button>
                                            </el-tooltip>
                                            <el-tooltip content="Mobile preview" placement="top">
                                                <el-button size="small" :type="previewMode === 'mobile' ? 'primary' : ''" @click="previewMode='mobile'">
                                                    <i class="fas fa-mobile-alt"></i>
                                                </el-button>
                                            </el-tooltip>
                                        </el-button-group>
                                    </div>
                                </div>
                            </template>
                            <div class="cp_nor_preview_wrap">
                              <div class="cp_nor_preview_frame" :class="'preview-' + previewMode">
                                  <iframe
                                      ref="previewIframe"
                                      class="cp_nor_preview_iframe"
                                      :srcdoc="previewSrcDoc"
                                      sandbox="allow-same-origin"
                                      title="Campaign email preview"
                                      @load="resizePreviewIframe"
                                  ></iframe>
                              </div>
                          </div>
                        </el-card>
                    </div>
                </div>

            </main>
        </div>
    </el-drawer>
  `,

  components: { EmailEditorPane, EmailSubjectPane, EmailRecipientPane },

  props: {
    visible: Boolean,
    campaignData: Object,
    availableLists: Array,
    availableTemplates: Array,
    availableTags: Array,
    availableSegments: Array,
  },

  emits: ["close", "saved"],

  setup(props, { emit }) {
    const currentStep = ref(0);
    const steps = [
      { title: "Basic Settings", desc: "Name & type", icon: "fas fa-cog" },
      { title: "Email Composer", desc: "Design email", icon: "fas fa-edit" },
      { title: "Subject & Tracking", desc: "Subject & sender", icon: "fas fa-envelope" },
      { title: "Recipients", desc: "Choose audience", icon: "fas fa-users" },
      { title: "Review & Send", desc: "Finalize & send", icon: "fas fa-paper-plane" },
    ];

    const GLOBAL_VAR_NAME = "camp_norm_main_data";
    const isInitialLoading = ref(false);
    const componentKey = ref(0); 
    const isSidebarCollapsed = ref(false); 



    // Theme & Logo Management
    const isDarkMode = ref(false);
    const logoUrl = ref('');
    let themeObserver = null;

    const updateLogo = () => {
      isDarkMode.value = document.documentElement.getAttribute('data-theme') === 'dark' || document.documentElement.classList.contains('dark');
      console.log('theme detectedis :' +isDarkMode.value);
      if (window.ccspmailer_admin) {
        logoUrl.value = isDarkMode.value 
          ? window.ccspmailer_admin.ccspmailer_logo_dark 
          : window.ccspmailer_admin.ccspmailer_logo_light;
      }
      console.log("logo url is :"+logoUrl.value);
    };

    onMounted(() => {
      updateLogo();
      themeObserver = new MutationObserver(updateLogo);
      themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme', 'class'] });
    });

    onBeforeUnmount(() => {
      if (themeObserver) themeObserver.disconnect();
    });

    // ============================================================
    // FIX #1: Helper to build a default recipients object in the
    // NEW canonical format (matches the save_and_send payload).
    // ============================================================
    const buildDefaultRecipients = () => ({
      active_tab: "lists_tags",
      primary_filter: {
        lists_tags: {
          enabled: true,
          lists: { include: { operator: "any", items: [] }, exclude: { operator: "any", items: [] } },
          tags: { include: { operator: "any", items: [] }, exclude: { operator: "any", items: [] } },
          companies: { include: { operator: "any", items: [] }, exclude: { operator: "any", items: [] } }
        },
        segments: { enabled: false, segment_ids: [], logic: "or", exclude: false },
        subscription: { enabled: false, statuses: [] },
        engagement: {
          enabled: false,
          opens: { enabled: false, value: 30, unit: "days" },
          clicks: { enabled: false, value: 60, unit: "days" },
          no_engagement: { enabled: false, value: 90, unit: "days" },
          last_active: { enabled: false, value: 30, unit: "days" },
          score_min: { enabled: false, value: 0 }
        },
        advanced: {
          enabled: false, contact_type: [], country: [], language: [],
          source: [], date_added_range: null, email_domain: []
        }
      },
      secondary_filter: {
        enabled: false,
        preferences: {
          email_categories: [], topics_of_interest: [], product_interests: [],
          match_mode: "any", missing_handling: "include"
        }
      },
      coverage: 0,
      final_count: 0
    });

    // ============================================================
    // FIX #2: Normalize recipients data to the NEW canonical
    // format. If the data is already in NEW format (has
    // primary_filter), it is passed through untouched. If it is
    // in the OLD format (include/exclude/segment_id/advanced_filter),
    // it is transformed into the NEW format so that both
    // save_campaign_draft_wizard AND save_and_send_normal_campaign_wizard
    // receive identical recipient payload structures.
    // ============================================================
    const normalizeRecipientsFormat = (recipients) => {
      const defaults = buildDefaultRecipients();
      if (!recipients || typeof recipients !== 'object') return defaults;

      // Already in NEW format — pass through (shallow clone to be safe)
      if (recipients.primary_filter) {
        return { ...recipients };
      }

      // OLD format detected — transform to NEW format
      const oldIncludeLists = (recipients.include && Array.isArray(recipients.include.lists)) ? recipients.include.lists : [];
      const oldIncludeTags  = (recipients.include && Array.isArray(recipients.include.tags))  ? recipients.include.tags  : [];
      const oldExcludeLists = (recipients.exclude && Array.isArray(recipients.exclude.lists)) ? recipients.exclude.lists : [];
      const oldExcludeTags  = (recipients.exclude && Array.isArray(recipients.exclude.tags))  ? recipients.exclude.tags  : [];

      return {
        active_tab: "lists_tags",
        primary_filter: {
          ...defaults.primary_filter,
          lists_tags: {
            enabled: true,
            lists: {
              include: { operator: "any", items: oldIncludeLists },
              exclude: { operator: "any", items: oldExcludeLists }
            },
            tags: {
              include: { operator: "any", items: oldIncludeTags },
              exclude: { operator: "any", items: oldExcludeTags }
            },
            companies: {
              include: { operator: "any", items: [] },
              exclude: { operator: "any", items: [] }
            }
          }
        },
        secondary_filter: defaults.secondary_filter,
        coverage: recipients.coverage || 0,
        final_count: 0
      };
    };

    const wizardData = reactive({
      id: null,
      name: "",
      description: "",
      email_types: "newsletter",
      use_global_from: false,
      from_name: "",
      from_email: "",
      reply_to: "",
      template_id: "0",
      email_content: "",
      email_content_raw: "",
      subjects: [{ text: "", percentage: 100 }],
      pre_header: "",
      add_utm: false,
      utm: { source: "", medium: "", name: "", term: "", content: "" },
      // ============================================================
      // FIX #3: Initialize recipient_filter in the NEW canonical
      // format (with primary_filter, secondary_filter, active_tab,
      // final_count). Previously this was the OLD format which
      // caused save_draft (when user didn't visit Recipients step)
      // to send a different payload structure than save_send.
      // ============================================================
      recipient_filter: buildDefaultRecipients(),
      settings: {
        track_opens: false,
        track_clicks: false,
        unsubscribe_link: true,
        send_time_optimization: false,
        a_b_test: false,
        keep_global_header: true,
        keep_global_footer: true,
        view_in_browser: false,
        followuserpreferences: false,
      },
      schedule_type: "immediate",
      schedule_time: null,
      schedule_range: null,
      status: "draft",
      sent_at: null, 
    });

// new preview 

const previewIframe = ref(null);

const previewSrcDoc = computed(() => {
    const emailHtml = String(wizardData.email_content || "").trim();

    if (!emailHtml) {
        return `
            <!DOCTYPE html>
            <html>
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1">
            </head>
            <body></body>
            </html>
        `;
    }

    const isFullDocument =
        /<!doctype\s+html/i.test(emailHtml) ||
        /<html[\s>]/i.test(emailHtml);

    if (isFullDocument) {
        let documentHtml = emailHtml;

        if (!/<meta[^>]+charset/i.test(documentHtml)) {
            documentHtml = documentHtml.replace(
                /<head([^>]*)>/i,
                '<head$1><meta charset="UTF-8">',
            );
        }

        if (!/<meta[^>]+name=["']viewport["']/i.test(documentHtml)) {
            documentHtml = documentHtml.replace(
                /<head([^>]*)>/i,
                '<head$1><meta name="viewport" content="width=device-width, initial-scale=1">',
            );
        }

        return documentHtml;
    }

    return `
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
        </head>
        <body style="margin:0;padding:0;">
            ${emailHtml}
        </body>
        </html>
    `;
});

const resizePreviewIframe = () => {
    const iframe = previewIframe.value;
    if (!iframe) return;

    nextTick(() => {
        try {
            const document =
                iframe.contentDocument ||
                iframe.contentWindow?.document;

            if (!document) return;

            const bodyHeight = document.body?.scrollHeight || 0;
            const documentHeight = document.documentElement?.scrollHeight || 0;

            iframe.style.height = `${Math.max(bodyHeight, documentHeight, 600)}px`;
        } catch (error) {
            iframe.style.height = "600px";
        }
    });
};

// new preview 



    const savingDraft = ref(false);
    const draftSaved = ref(false);
    const previewMode = ref("desktop");
    const sending = ref(false);
    const estimatedContactsData = ref({
      estimated_contacts: 0,
      total_active: 0,
      percentage: 0,
      included_count: 0,
      excluded_count: 0,
    });

    const subjectPaneData = computed(() => {
      return {
        subjects: wizardData.subjects || [{ text: "", percentage: 100 }],
        preheader: wizardData.pre_header || "",
        useGlobalFrom: wizardData.use_global_from || false,
        fromName: wizardData.from_name || "",
        fromEmail: wizardData.from_email || "",
        replyToName: wizardData.reply_to_name || "",
        replyToEmail: wizardData.reply_to || "",
        utmEnabled: wizardData.add_utm || false,
        utm_source: wizardData.utm?.source || "",
        utm_medium: wizardData.utm?.medium || "",
        utm_campaign: wizardData.utm?.name || "",
        utm_term: wizardData.utm?.term || "",
        utm_content: wizardData.utm?.content || "",
        trackOpens: wizardData.settings?.track_opens || false,
        trackClicks: wizardData.settings?.track_clicks || false,
        includeUnsubscribe: wizardData.settings?.unsubscribe_link !== false,
        enableAbTest: wizardData.settings?.a_b_test || false,
        followuserpreferences: wizardData.settings?.followuserpreferences || false,
      };
    });

    const loadCampaignData = async (campaignId) => {
      if (!campaignId) return;
      isInitialLoading.value = true;
      try {
        const formData = new URLSearchParams({
          action: "ccspmailer_admin_action",
          admin_action: "get_single_normal_campaign_for_builder",
          nonce: ccspmailer_admin.nonce,
          campaign_id: campaignId,
        });
        const response = await fetch(ccspmailer_admin.ajax_url, {
          method: "POST",
          body: formData,
        });
        const res = await response.json();
        if (res.success && res.data) {
          ElNotification({
            title: "Campaign Loaded",
            message: "Campaign data loaded successfully.",
            type: "success",
            duration: 3000,
            position: "bottom-right",
          });
          window[GLOBAL_VAR_NAME] = res.data;
          mapDataToWizard(res.data);
        } else {
          ElNotification({
            title: "Failed to Load Campaign",
            message: res.data?.message || "Failed to load campaign data",
            type: "error",
            duration: 3000,
            position: "bottom-right",
          });
          handleClose();
        }
      } catch (error) {
        console.error("❌ Error loading campaign:", error);
        ElNotification({
          title: "Error Loading Campaign",
          message: "Error loading campaign data",
          type: "error",
          duration: 3000,
          position: "bottom-right",
        });
        handleClose();
      } finally {
        isInitialLoading.value = false;
      }
    };

    const mapDataToWizard = (data) => {
      wizardData.id = data.campaign.id;
      wizardData.name = data.campaign.name;
      wizardData.description = data.campaign.description;
      wizardData.email_types = data.campaign.email_type || "newsletter";
      wizardData.status = data.campaign.status || "draft";
      wizardData.sent_at = data.campaign.sent_at || data.campaign.sending_completed_at || null;
      wizardData.email_content = data.email.content || "";
      wizardData.template_id = data.email.template_id || "0";
      wizardData.use_global_from = data.email.from?.use_global ?? false;
      wizardData.from_name = data.email.from?.name || "";
      wizardData.from_email = data.email.from?.email || "";
      wizardData.reply_to = data.email.reply_to_email || "";
      wizardData.pre_header = data.email.preheader || "";
      if (data.subjects && data.subjects.subjects && data.subjects.subjects.length > 0) {
        wizardData.subjects = data.subjects.subjects;
        wizardData.settings.a_b_test = data.subjects.ab_test || false;
      } else {
        wizardData.subjects = [{ text: "", percentage: 100 }];
      }
      // ============================================================
      // FIX #4: Preserve recipients data as returned by the server
      // and normalize it to the NEW canonical format. Previously
      // this code stripped NEW format fields (primary_filter,
      // secondary_filter, active_tab, final_count) and rebuilt an
      // OLD format object — causing the draft save to send a
      // completely different recipients payload structure than the
      // send action. Now both paths share the same structure.
      // ============================================================
      if (data.recipients) {
        wizardData.recipient_filter = normalizeRecipientsFormat(data.recipients);
      } else {
        wizardData.recipient_filter = buildDefaultRecipients();
      }
      if (data.utm) {
        wizardData.add_utm = data.utm.enabled || false;
        wizardData.utm = data.utm.parameters || { source: "", medium: "", name: "", term: "", content: "" };
      }
      if (data.settings) {
        wizardData.settings = { ...wizardData.settings, ...data.settings };
      }
      if (data.schedule) {
        wizardData.schedule_type = data.schedule.type || "immediate";
        wizardData.schedule_time = data.schedule.scheduled_at || null;
        wizardData.schedule_range = data.schedule.range || null;
      }
      if (data.stats) {
        estimatedContactsData.value.estimated_contacts = data.stats.recipient_count || 0;
      }
      currentStep.value = 0;
    };

    const syncToGlobal = () => {
      if (!window[GLOBAL_VAR_NAME]) window[GLOBAL_VAR_NAME] = {};
      window[GLOBAL_VAR_NAME].campaign = {
        ...(window[GLOBAL_VAR_NAME].campaign || {}),
        id: wizardData.id,
        name: wizardData.name,
        description: wizardData.description,
        email_type: wizardData.email_types,
      };
      window[GLOBAL_VAR_NAME].email = {
        ...(window[GLOBAL_VAR_NAME].email || {}),
        content: wizardData.email_content,
        preheader: wizardData.pre_header,
        from: { use_global: wizardData.use_global_from, name: wizardData.from_name, email: wizardData.from_email },
      };
      window[GLOBAL_VAR_NAME].subjects = { ab_test: wizardData.settings.a_b_test, subjects: wizardData.subjects };
      // ============================================================
      // FIX #5: Normalize the recipients data when syncing to the
      // global payload. This is the single source of truth used by
      // BOTH saveDraft() and sendCampaign(), so normalizing here
      // guarantees both actions emit identical recipient payload
      // structures (the NEW canonical format).
      // ============================================================
      window[GLOBAL_VAR_NAME].recipients = normalizeRecipientsFormat(wizardData.recipient_filter);
      window[GLOBAL_VAR_NAME].settings = wizardData.settings;
      window[GLOBAL_VAR_NAME].utm = { enabled: wizardData.add_utm, parameters: wizardData.utm };
    };

    window.camp_norm_sync_from_children = (section, newData) => {
      if (!window[GLOBAL_VAR_NAME]) window[GLOBAL_VAR_NAME] = {};
      if (section === "subjects") {
        window[GLOBAL_VAR_NAME].subjects = newData.subjectsData;
        window[GLOBAL_VAR_NAME].email = { ...window[GLOBAL_VAR_NAME].email, ...newData.emailData };
        window[GLOBAL_VAR_NAME].utm = newData.utmData;
        window[GLOBAL_VAR_NAME].settings = { ...window[GLOBAL_VAR_NAME].settings, ...newData.settingsData };
        wizardData.subjects = newData.subjectsData.subjects;
        wizardData.settings.a_b_test = newData.subjectsData.ab_test;
        wizardData.pre_header = newData.emailData.preheader;
      }
      if (section === "recipients") {
        // ============================================================
        // FIX #6: Normalize data coming from the EmailRecipientPane
        // child as well, so wizardData.recipient_filter is always in
        // the NEW canonical format regardless of which structure
        // the child emits.
        // ============================================================
        const normalized = normalizeRecipientsFormat(newData);
        window[GLOBAL_VAR_NAME].recipients = normalized;
        wizardData.recipient_filter = normalized;
      }
    };

    const updateSubjectPaneData = (data) => {
      wizardData.subjects = data.subjects;
      wizardData.pre_header = data.preheader;
      wizardData.use_global_from = data.useGlobalFrom;
      wizardData.from_name = data.fromName;
      wizardData.from_email = data.fromEmail;
      wizardData.reply_to = data.replyToEmail;
      wizardData.settings.track_opens = data.trackOpens;
      wizardData.settings.track_clicks = data.trackClicks;
      wizardData.settings.a_b_test = data.enableAbTest;
      wizardData.add_utm = data.showUtm;
      wizardData.utm.source = data.utm_source;
      wizardData.utm.medium = data.utm_medium;
      wizardData.utm.name = data.utm_campaign;
      wizardData.utm.term = data.utm_term;
      wizardData.utm.content = data.utm_content;
      wizardData.settings.followuserpreferences = data.followuserpreferences;
      wizardData.settings.unsubscribe_link = data.includeUnsubscribe;
    };

    const handleRecipientFilterChange = (newFilter) => {
      // ============================================================
      // FIX #7: Normalize on recipient change as an extra safety
      // net so the wizard state stays consistent with the global
      // payload structure used by both save paths.
      // ============================================================
      const normalized = normalizeRecipientsFormat(newFilter);
      wizardData.recipient_filter = normalized;
      window.camp_norm_sync_from_children("recipients", normalized);
      calculateEstimatedContacts();
    };

    const calculateEstimatedContacts = () => {
      const formData = new URLSearchParams({
        action: "ccspmailer_admin_action",
        admin_action: "get_estimated_contacts_with_filter",
        nonce: ccspmailer_admin.nonce,
        recipient_filter: JSON.stringify(wizardData.recipient_filter),
      });
      fetch(ccspmailer_admin.ajax_url, { method: "POST", body: formData })
        .then((r) => r.json())
        .then((data) => {
          if (data.success && data.data) estimatedContactsData.value = data.data;
        });
    };

    watch(
      () => props.visible,
      (isVisible) => {
        if (isVisible && props.campaignData?.id) {
          updateLogo(); // Ensure logo is updated when drawer opens
          if (wizardData.id !== props.campaignData.id) {
            resetWizard();
            componentKey.value++; 
            loadCampaignData(props.campaignData.id);
          }
        } else if (!isVisible) {
          resetWizard();
          componentKey.value++; 
        }
      },
    );

    const resetWizard = () => {
      wizardData.id = null;
      wizardData.name = "";
      wizardData.subjects = [{ text: "", percentage: 100 }];
      wizardData.email_content = "";
      wizardData.status = "draft";
      wizardData.sent_at = null;
      // ============================================================
      // FIX #8: Reset recipient_filter back to the NEW canonical
      // default structure so a fresh wizard always starts in the
      // correct format.
      // ============================================================
      wizardData.recipient_filter = buildDefaultRecipients();
      window[GLOBAL_VAR_NAME] = null;
    };

    const canProceed = (stepIndex) => {
      if (stepIndex < currentStep.value) return true;
      if (stepIndex === currentStep.value) return true;
      return false;
    };

    const goToStep = (index) => {
      if (index <= currentStep.value || (index === currentStep.value + 1 && validateStep(currentStep.value))) {
        currentStep.value = index;
        if (index === 3) setTimeout(calculateEstimatedContacts, 100);
      }
    };

    const validateStep = (step) => {
      if (step === 0 && !wizardData.name) {
        ElNotification({ title: "Validation Error", message: "Campaign name is required to proceed.", type: "error", duration: 3000, position: "bottom-right" });
        return false;
      }
      if (step === 1 && !wizardData.email_content) {
        ElNotification({ title: "Validation Error", message: "Email content cannot be empty.", type: "error", duration: 3000, position: "bottom-right" });
        return false;
      }
      if (step === 2) {
        const hasSubject = wizardData.subjects.some((s) => s.text && s.text.trim() !== "");
        if (!hasSubject) {
          ElNotification({ title: "Validation Error", message: "At least one subject line is required to proceed.", type: "error", duration: 3000, position: "bottom-right" });
          return false;
        }
        if (!wizardData.use_global_from) {
          if (!wizardData.from_name || !wizardData.from_email) {
            ElNotification({ title: "Validation Error", message: "From Name and From Email are required when not using global settings", type: "error", duration: 3000, position: "bottom-right" });
            return false;
          }
        }
      }
      if (step === 3) {
        if (window[GLOBAL_VAR_NAME] && window[GLOBAL_VAR_NAME].recipients.coverage === 0) {
          ElNotification({ title: "Validation Error", message: "No recipients selected.", type: "error", duration: 3000, position: "bottom-right" });
          return false;
        }
      }
      return true;
    };

    const nextStep = () => { if (validateStep(currentStep.value)) currentStep.value++; };
    const prevStep = () => { currentStep.value--; };
    const handleClose = () => { emit("close"); };

    const saveDraft = async () => {
      if (!wizardData.name) {
        ElNotification({ title: "Validation Error", message: "Campaign name is required", type: "error", duration: 3000, position: "bottom-right" });
        return;
      }
      savingDraft.value = true;
      syncToGlobal();
      try {
        const formData = new URLSearchParams({
          action: "ccspmailer_admin_action",
          admin_action: "save_campaign_draft_wizard",
          nonce: ccspmailer_admin.nonce,
          campaign_id: wizardData.id,
          data: JSON.stringify(window[GLOBAL_VAR_NAME]),
        });
        const response = await fetch(window.ajaxurl || "/wp-admin/admin-ajax.php", { method: "POST", body: formData });
        const res = await response.json();
        if (res.success) {
          draftSaved.value = true;
          ElNotification({ title: "Success", message: "Draft saved successfully!", type: "success", duration: 3000, position: "bottom-right" });
          setTimeout(() => { draftSaved.value = false; }, 3000);
        } else {
          ElNotification({ title: "Error", message: res.data || "Failed to save draft", type: "error", duration: 3000, position: "bottom-right" });
        }
      } catch (error) {
        console.error("Error saving draft:", error);
        ElNotification({ title: "Error", message: "An error occurred while saving draft", type: "error", duration: 3000, position: "bottom-right" });
      } finally {
        savingDraft.value = false;
      }
    };

    const confirmSendCampaign = async () => {
      try {
        await ElMessageBox.confirm(
          `Are you sure you want to ${wizardData.schedule_type === "immediate" ? "send" : "schedule"} this campaign?`,
          "Confirm Action",
          { type: "warning" }
        );
        await sendCampaign();
      } catch (e) {}
    };

    const sendCampaign = async () => {
      sending.value = true;
      syncToGlobal();
      if (!wizardData.name) {
        ElNotification({ title: "Validation Error", message: "Campaign name is required", type: "error", duration: 3000, position: "bottom-right" });
        sending.value = false; return;
      }
      const hasSubject = wizardData.subjects.some((s) => s.text && s.text.trim() !== "");
      if (!hasSubject) {
        ElNotification({ title: "Validation Error", message: "At least one subject line is required", type: "error", duration: 3000, position: "bottom-right" });
        sending.value = false; return;
      }
      if (!wizardData.use_global_from && (!wizardData.from_name || !wizardData.from_email)) {
        ElNotification({ title: "Validation Error", message: "From settings are incomplete", type: "error", duration: 3000, position: "bottom-right" });
        sending.value = false; return;
      }
      if (window.camp_norm_main_data.recipients.coverage === 0) {
        ElNotification({ title: "Validation Error", message: "No recipients selected", type: "error", duration: 3000, position: "bottom-right" });
        sending.value = false; return;
      }
      try {
        const payload = { ...window[GLOBAL_VAR_NAME] };
        payload.campaign.status = "active";
        const formData = new URLSearchParams({
          action: "ccspmailer_admin_action",
          admin_action: "save_and_send_normal_campaign_wizard",
          nonce: ccspmailer_admin.nonce,
          campaign_id: wizardData.id,
          data: JSON.stringify(payload),
        });
        const response = await fetch(window.ajaxurl || "/wp-admin/admin-ajax.php", { method: "POST", body: formData });
        const res = await response.json();
        if (res.success) {
          ElNotification({ title: "Success", message: res.data.message || "Campaign processed successfully!", type: "success", duration: 5000, position: "bottom-right" });
          emit("saved");
          handleClose();
        } else {
          ElNotification({ title: "Error", message: res.data || "Error processing campaign", type: "error", duration: 3000, position: "bottom-right" });
        }
      } catch (e) {
        console.error("Error:", e);
        ElNotification({ title: "Error", message: "An error occurred while processing the campaign", type: "error", duration: 3000, position: "bottom-right" });
      } finally {
        sending.value = false;
      }
    };

    const formatDate = (dateString) => {
      if (!dateString) return "";
      const date = new Date(dateString);
      return date.toLocaleDateString("en-US", {
        year: "numeric", month: "short", day: "numeric",
        hour: "2-digit", minute: "2-digit",
      });
    };

    const formatNumber = (num) => (num || 0).toLocaleString();

    return {
      currentStep,
      steps,
      wizardData,
      subjectPaneData,
      estimatedContactsData,
      previewMode,

      previewSrcDoc,
previewIframe,
resizePreviewIframe,


      sending,
      isInitialLoading,
      saveDraft,
      savingDraft,
      draftSaved,
      formatDate,
      handleRecipientFilterChange,
      syncToGlobal,
      updateSubjectPaneData,
      canProceed,
      goToStep,
      validateStep,
      nextStep,
      prevStep,
      handleClose,
      confirmSendCampaign,
      componentKey,
      formatNumber,
      isSidebarCollapsed,
      isDarkMode,
      logoUrl
    };
  },
};


/**
 * Create/Edit Campaign Modal Component
 */
const CreateCampaignModal = {
  template: `
        <el-dialog :model-value="visible" :title="isEdit ? 'Edit Campaign' : 'Create New Campaign'" width="600px" @close="handleClose" @update:model-value="(val) => !val && handleClose()" class="ccsp-norm-camp-create">
            <div v-if="loadingData" style="text-align: center; padding: 40px;">
                <div style="font-size: 24px; color: #0ea5e9; margin-bottom: 12px;"><i class="fas fa-spinner fa-spin"></i></div>
                <p style="color: #64748b;">Loading campaign data...</p>
            </div>
            <el-form v-if="!loadingData" :model="form" label-width="140px"  @submit.prevent="handleSubmit">
                <el-form-item label="Campaign Name" style="line-height: 1.2;" required>
                    <el-input v-model="form.name" placeholder="e.g., Summer Sale Campaign" clearable autofocus></el-input>
                    <small style="color: #94a3b8; display: block; margin-top: 4px; line-height: 1rem;">Give your campaign a descriptive name for easy identification</small>
                </el-form-item>
                <el-form-item label="Description">
                    <el-input v-model="form.description" type="textarea" rows="4" placeholder="Add internal notes about this campaign (optional)" clearable></el-input>
                    <small style="color: #94a3b8; display: block; margin-top: 4px;line-height: 1rem;">Internal notes to help you remember the campaign purpose</small>
                </el-form-item>
                <el-form-item label="Automation" required>
                    <div style="display: flex; flex-direction: column; align-items: flex-start; gap: 12px;">
                        <el-switch v-model="form.is_automation" :active-value="1" :inactive-value="0" active-text="Yes" inactive-text="No" style="flex-shrink: 0; margin-top: 2px;"></el-switch>
                        <div>
                            <span style="font-size: 14px;  line-height: 1.4;">Use in Automation</span>
                            <small style="color: #94a3b8; display: block; margin-top: 4px; line-height: 1.5;">Enable this to make the campaign available for automation workflows.</small>
                        </div>
                    </div>
                </el-form-item>
                <el-alert v-if="!isEdit" title="Next Steps" type="info" :closable="false" style="margin-top: 16px;">
                    <p style="margin: 0; font-size: 13px;">After creating the campaign, you'll be able to configure email settings, content, recipients, and more using the campaign builder.</p>
                </el-alert>
            </el-form>
            <template #footer >
                <el-button @click="handleClose">Cancel</el-button>
                <el-button type="primary" @click="handleSubmit" :loading="submitting">{{ isEdit ? 'Update Campaign' : 'Create Campaign' }}</el-button>
            </template>
        </el-dialog>
    `,
  props: {
    visible: Boolean,
    editingCampaign: Object,
    availableLists: Array,
    availableTemplates: Array,
  },
  emits: ["save", "close"],
  setup(props, { emit }) {
    const submitting = ref(false);
    const loadingData = ref(false);
    const isEdit = ref(false);
    const form = reactive({
      id: null,
      name: "",
      description: "",
      is_automation: 0,
    });

    const handleSubmit = async () => {
      if (!form.name.trim()) {
        ElNotification({
          title: "Validation Error",
          message: "Campaign name is required",
          type: "error",
          duration: 3000,
          position: "bottom-right",
        });
        return;
      }
      submitting.value = true;
      try {
        const formData = new URLSearchParams({
          action: "ccspmailer_admin_action",
          admin_action: isEdit.value
            ? "edit_campaign_vue"
            : "create_campaign_vue",
          nonce: ccspmailer_admin.nonce,
          campaign_id: form.id || 1,
          name: form.name,
          description: form.description,
          is_automation: form.is_automation,
        });
        const response = await fetch(
          window.ajaxurl || "/wp-admin/admin-ajax.php",
          { method: "POST", body: formData },
        );
        const data = await response.json();
        if (data.success) {
          ElNotification({
            title: "Success",
            message: isEdit.value
              ? "Campaign updated successfully!"
              : "Campaign created successfully!",
            type: "success",
            duration: 3000,
            position: "bottom-right",
          });
          emit("save");
          handleClose();
        } else {
          ElNotification({
            title: "Error",
            message: data.data || "Failed to save campaign",
            type: "error",
            duration: 3000,
            position: "bottom-right",
          });
        }
      } catch (error) {
        console.error("Error saving campaign:", error);
        ElNotification({
          title: "Error",
          message: "An error occurred while saving",
          type: "error",
          duration: 3000,
          position: "bottom-right",
        });
      } finally {
        submitting.value = false;
      }
    };
    const handleClose = () => {
      resetForm();
      emit("close");
    };
    const resetForm = () => {
      form.id = null;
      form.name = "";
      form.description = "";
      form.is_automation = 0;
      isEdit.value = false;
      loadingData.value = false;
    };
    const loadEditData = async (campaignData) => {
      if (!campaignData || !campaignData.id) return;
      loadingData.value = true;
      isEdit.value = true;
      try {
        form.id = campaignData.id;
        form.name = campaignData.name || "";
        form.description =
          campaignData.camp_description || campaignData.description || "";
        form.is_automation =
          campaignData.is_automation !== undefined
            ? parseInt(campaignData.is_automation)
            : 0;
      } catch (error) {
        console.error("Error loading edit data:", error);
        ElNotification({
          title: "Error",
          message: "Failed to load campaign data",
          type: "error",
          duration: 3000,
          position: "bottom-right",
        });
      } finally {
        loadingData.value = false;
      }
    };
    watch(
      () => props.editingCampaign,
      (newVal) => {
        if (newVal && newVal.id && props.visible) loadEditData(newVal);
      },
      { deep: true },
    );
    watch(
      () => props.visible,
      (newVal) => {
        if (newVal && props.editingCampaign && props.editingCampaign.id)
          loadEditData(props.editingCampaign);
        else if (newVal) resetForm();
      },
    );
    return { form, submitting, isEdit, loadingData, handleSubmit, handleClose };
  },
};

/**
 * Campaign Analytics Drawer Component
 */
/**
 * Campaign Analytics Drawer Component
 */
const CampaignAnalyticsDrawer = {
  template: `
        <el-drawer v-model="isVisible" direction="rtl" size="85%" :before-close="handleClose" custom-class="cpcnorm_drawer_body" :with-header="false" @open="initDrawer">
            <!-- Fixed Header Block -->
            <div class="cpcnorm_fixed_header">
                <div class="cpcnorm_header_top"><div class="cpcnorm_identity">
                    <h2 class="cpcnorm_campaign_name">{{ campaign.name }}</h2>
                    <div v-if="['scheduled','running','completed'].includes(campaign.status)" class="cpcnorm_running_status" :class="{completed:campaign.status==='completed',scheduled:campaign.status==='scheduled'}">
                    <span v-if="campaign.status==='running'" class="cpcnorm_ripple"></span>
                    <i v-if="campaign.status==='completed'" class="fas fa-check-circle"></i>
                    <i v-if="campaign.status==='scheduled'" class="far fa-clock"></i>
                    <span class="cpcnorm_status_text">{{ campaign.status==='completed'?'Completed':campaign.status==='running'?'Running':'Scheduled' }}</span>
                    <span v-if="campaign.status==='scheduled'" class="cpcnorm_schedule_time">{{ campaign.schedule_time }}</span>
                    <div class="cpcnorm_progress_wrap"><div class="cpcnorm_progress_bar" :style="{width:(campaign.status==='completed'?100:(campaign.status==='running'?campaign.completion:0))+'%'}"></div></div>
                    <span class="cpcnorm_progress_text">{{ campaign.status==='completed'?100:(campaign.status==='running'?campaign.completion:0) }}%</span>
                    </div></div>
                </div>
                <div class="cpcnorm_header_bottom">
                    <div class="cpcnorm_stats_container">
                        <div class="cpcnorm_stat_card"><div class="stat-icon"><i class="fas fa-users"></i></div><div class="stat-info"><span class="stat-val">{{ formatNum(campaign.stats.recipients) }}</span><span class="stat-label">Recipients</span></div></div>
                        <div class="cpcnorm_stat_card"><div class="stat-icon sent"><i class="fas fa-paper-plane"></i></div><div class="stat-info"><span class="stat-val">{{ formatNum(campaign.stats.sent) }}</span><span class="stat-label">Sent</span></div></div>
                        <div class="cpcnorm_stat_card" ><div class="stat-icon pending"><i class="fas fa-clock"></i></div><div class="stat-info"><span class="stat-val">{{ formatNum(campaign.stats.pending) }}</span><span class="stat-label">Pending</span></div></div>
                        <div class="cpcnorm_stat_card"><div class="stat-icon opens"><i class="fas fa-envelope-open"></i></div><div class="stat-info"><span class="stat-val">{{ formatNum(campaign.stats.opens) }}</span><span class="stat-label">Opens ({{ campaign.stats.openRate }}%)</span></div></div>
                        <div class="cpcnorm_stat_card"><div class="stat-icon clicks"><i class="fas fa-mouse-pointer"></i></div><div class="stat-info"><span class="stat-val">{{ formatNum(campaign.stats.clicks) }}</span><span class="stat-label">Clicks ({{ campaign.stats.clickRate }}%)</span></div></div>
                        <div class="cpcnorm_stat_card"><div class="stat-icon bounce"><i class="fas fa-exclamation-triangle"></i></div><div class="stat-info"><span class="stat-val warn">{{ formatNum(campaign.stats.bounced) }}</span><span class="stat-label">Bounced</span></div></div>
                        <div class="cpcnorm_stat_card"><div class="stat-icon unsub"><i class="fas fa-user-slash"></i></div><div class="stat-info"><span class="stat-val error">{{ formatNum(campaign.stats.unsubscribed) }}</span><span class="stat-label">Unsubscribed</span></div></div>
                    </div>
                    <div class="cpcnorm_meta_container">
                        <div class="cpcnorm_tags_wrap">
                            <div class="cpcnorm_tag_group"><span class="group-label"><i class="fas fa-list"></i> Lists:</span><span v-for="list in campaign.lists" :key="'list-'+list.id" class="meta-badge list-badge">{{ list.name }}</span><span v-if="!campaign.lists.length" class="muted">None</span></div>
                            <div class="cpcnorm_tag_group"><span class="group-label"><i class="fas fa-tags"></i> Tags:</span><span v-for="tag in campaign.tags" :key="'tag-'+tag.id" class="meta-badge tag-badge">{{ tag.name }}</span></div>
                            <div class="cpcnorm_tag_group" v-if="campaign.dynamic_conditions && campaign.dynamic_conditions.length"><span class="group-label"><i class="fas fa-filter"></i> Conditions:</span><span v-for="(cond, idx) in campaign.dynamic_conditions" :key="idx" class="meta-badge cond-badge"><i class="fas fa-code"></i> {{ cond }}</span></div>
                            <div class="cpcrecur_tag_group"><span class="group-label-rec"><i class="fas fa-calendar-alt"></i> Sent at:</span><span class="meta-badge-rec" style="background:#f1f5f9; color:#475569;">{{ campaign.schedule }}</span></div>
                        </div>
                        <div class="cpcnorm_header_actions">
                            <el-button size="small" @click="refreshAllData" :loading="isRefreshing"> <i class="fas fa-sync-alt"></i> Refresh</el-button>
                            <el-button type="primary" size="small" @click="exportData"> <i class="fas fa-download"></i> Export</el-button>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Scrollable Content Block -->
            <div class="cpcnorm_content_body">
                <el-tabs v-model="activeTab" type="card" class="cpcnorm_tabs" @tab-click="handleTabClick">
                    <el-tab-pane label="Statistics" name="stats">
                        <div class="cpcnorm_tab_content" v-loading="loading.stats">
                            <div class="cpcnorm_charts_layout">
                                <div class="chart-row"><div class="chart-box"><div class="chart-header"><i class="fas fa-chart-line"></i> Engagement & Performance Trends</div><div ref="chartEngagement" class="chart-area"></div></div><div class="chart-box"><div class="chart-header flex-header"><span><i class="fas fa-globe"></i> Global Engagement Map <el-tooltip content="Administrative boundaries are derived from publicly available geographic datasets and may differ from official representations used by individual countries." placement="top" style ="max-width:320px" ><el-tag size="mini" type="info" style="max-height:1rem; font-size: .6rem; text-transform: capitalize;" >for illustration only</el-tag></el-tooltip></span><el-select v-model="mapMetric" size="mini" @change="updateWorldMap" style="width:130px;"><el-option label="Cumulative" value="cumulative"></el-option><el-option label="Opens" value="opens"></el-option><el-option label="Clicks" value="clicks"></el-option></el-select></div><div ref="chartWorldMap" class="chart-area"></div></div></div>                                <div class="chart-row"><div class="chart-box"><div class="chart-header"><i class="fas fa-laptop"></i> Device Breakdown</div><div ref="chartDevice" class="chart-area"></div></div><div class="chart-box"><div class="chart-header"><i class="fas fa-fire"></i> Activity Heatmap</div><div ref="chartHeatmap" class="chart-area"></div></div></div>
                                <div class="chart-row"><div class="chart-box" style="position: relative;"><div class="chart-header" style="display: flex; justify-content: space-between; align-items: center;"><div><i class="fas fa-vial"></i> A/B Subject Variant Performance</div><span v-if="abVariantStats && abVariantStats.summary" style="font-size: 11px; color: #94a3b8;">{{ abVariantStats.summary.total_variants }} Variants</span></div><div ref="chartAbVariantPie" class="chart-area" style="height: 380px;"></div></div><div class="chart-box" style="position: relative;"><div class="chart-header" style="display: flex; justify-content: space-between; align-items: center;"><div><i class="fas fa-city"></i> A/B Distribution (Top Cities)</div><span v-if="abChartData && abChartData.cityChartData" style="font-size: 11px; color: #94a3b8;">{{ abChartData.cityChartData.totalCities }} Cities</span></div><div ref="chartAbCityBar" class="chart-area" style="height: 380px;"></div></div></div>
                                <div class="chart-row"><div class="chart-box"><div class="chart-header"><i class="fas fa-map-marker-alt"></i> Client Location</div><div ref="chartGeo" class="chart-area"></div></div><div class="chart-box"><div class="chart-header"><i class="fas fa-envelope"></i> Email Clients</div><div ref="chartClients" class="chart-area"></div></div></div>
                            </div>
                        </div>
                    </el-tab-pane>
                    <el-tab-pane label="Activity Log" name="activity">
                        <div class="cpcnorm_tab_content" v-loading="loading.activity">
                            <div class="cpcnorm_toolbar"><el-input v-model="activityFilters.search" placeholder="Search..." size="small" style="width:200px" clearable /></div>
                            <el-table :data="activityData" style="width:100%" border size="small" stripe height="auto" max-height="100%">
                                <el-table-column label="Type" width="90" align="center"><template #default="{row}"><span :class="'event-badge ' + row.type.toLowerCase()"><i :class="getEventIcon(row.type)"></i> {{ row.type }}</span></template></el-table-column>
                                <el-table-column label="Recipient" min-width="180"><template #default="{row}"><div class="recipient-cell"><div class="avatar" :style="{background: getAvatarColor(row.email)}">{{ (row.subscriber_name || row.email).charAt(0) }}</div><div class="details"><span class="name">{{ row.subscriber_name }}</span><span class="email">{{ row.email }}</span></div></div></template></el-table-column>
                                <el-table-column prop="detail" label="Details" min-width="180" show-overflow-tooltip />
                                <el-table-column prop="ip" label="IP" width="130" />
                                <el-table-column label="Location" width="120"><template #default="{row}"><span v-if="row.city">{{ row.city }}, {{ row.country }}</span><span v-else class="muted">—</span></template></el-table-column>
                                <el-table-column label="Meta" width="70" align="center"><template #default="{row}"><el-popover v-if="row.metadata" placement="left" :width="300" trigger="hover"><template #reference><i class="fas fa-info-circle meta-trigger"></i></template><div class="meta-popover-content"><h4>Metadata</h4><div class="meta-list"><div v-for="(val, key) in row.metadata" :key="key" class="meta-item"><span class="meta-key">{{ formatKey(key) }}</span><span class="meta-val">{{ val }}</span></div></div></div></el-popover></template></el-table-column>
                                <el-table-column prop="time" label="Time" width="170" />
                            </el-table>
                            <div class="cpcnorm_pagination" v-if="activityData.length"><el-pagination layout="prev, pager, next" :total="activityPagination.total" :page-size="activityPagination.pageSize" :current-page="activityPagination.currentPage" @current-change="handleActivityPageChange" /></div>
                        </div>
                    </el-tab-pane>
                    <el-tab-pane label="Recipients" name="recipients">
                        <div class="cpcnorm_tab_content" v-loading="loading.recipients">
                            <div class="cpcnorm_toolbar">
                                <el-input v-model="recipientFilters.search" placeholder="Search by name or email..." size="small" style="width:220px" clearable @input="handleRecipientsSearch" />
                                <el-select v-model="recipientFilters.engagement" placeholder="Filter by engagement" clearable size="small" style="width:180px; margin-left:8px;" @change="handleRecipientsSearch"><el-option label="All Recipients" value=""></el-option><el-option label="Not Opened" value="not_opened"></el-option><el-option label="Not Clicked" value="not_clicked"></el-option></el-select>
                            </div>
                            <el-table :data="recipientsData" style="width:100%" border size="small" height="auto" @sort-change="handleRecipientsSort">
                                <el-table-column label="Recipient" min-width="200"><template #default="{row}"><div class="recipient-cell"><div class="avatar" :style="{background: getAvatarColor(row.email)}">{{ row.name.charAt(0) }}</div><div class="details"><span class="name">{{ row.name }}</span><span class="email">{{ row.email }}</span></div></div></template></el-table-column>
                                <el-table-column label="Status" width="100" prop="status" sortable><template #default="{row}"><span :class="'status-badge ' + row.statusClass">{{ row.status }}</span></template></el-table-column>
                                <el-table-column prop="opens" label="Opens" width="80" align="center" sortable />
                                <el-table-column prop="clicks" label="Clicks" width="80" align="center" sortable />
                                <el-table-column prop="last_activity" label="Last Activity" min-width="150" sortable />
                                <el-table-column label="Actions" width="140" fixed="right" align="center"><template #default="{row}"><el-button-group><el-tooltip content="View Details" placement="top"><el-button type="primary" size="small" @click="showSubscriberDetail(row)"><i class="fas fa-eye"></i></el-button></el-tooltip><el-tooltip content="Resend Email" placement="top"><el-button type="warning" size="small" @click="resendEmail(row)"><i class="fas fa-redo"></i></el-button></el-tooltip></el-button-group></template></el-table-column>
                            </el-table>
                            <div class="cpcnorm_pagination" v-if="recipientsData.length"><el-pagination layout="prev, pager, next" :total="recipientsPagination.total" :page-size="recipientsPagination.pageSize" :current-page="recipientsPagination.currentPage" @current-change="handleRecipientsPageChange" /></div>
                        </div>
                    </el-tab-pane>
                    <el-tab-pane label="Template" name="template">
                        <div class="cpcnorm_tab_content" v-loading="loading.template">
                            <div class="template-layout" v-if="template.html"><div class="template-sidebar"><h4>Details</h4><p><strong>Name:</strong> {{ template.name }}</p><p><strong>Subject:</strong> {{ template.subject }}</p><p><strong>Preheader:</strong> {{ template.preheader }}</p></div><div class="template-preview"><iframe :srcdoc="template.html" frameborder="0"></iframe></div></div>
                            <div v-else class="cpcnorm_no_data"><p>Template unavailable.</p></div>
                        </div>
                    </el-tab-pane>
                    <el-tab-pane label="Actions" name="actions">
                        <div class="cpcnorm_tab_content cpnormac_actions_wrap" v-loading="isActionLoading">
                            <div class="cpnormac_action_section" v-loading="actionLoading.tags" element-loading-text="Assigning tags...">
                                <div class="cpnormac_section_header">
                                    <div class="cpnormac_section_icon"><i class="fas fa-tags"></i></div>
                                    <div class="cpnormac_section_title">
                                        <h3>Assign Tags</h3>
                                        <p>Tag subscribers based on their engagement with this campaign</p>
                                    </div>
                                </div>
                                <div class="cpnormac_section_body">
                                    <div class="cpnormac_field_row">
                                        <div class="cpnormac_field_group">
                                            <label class="cpnormac_field_label">Select Tags</label>
                                            <el-select v-model="actionForm.selectedTags" multiple   placeholder="Choose tags to assign" size="default" style="width:100%;">
                                                <el-option v-for="tag in availableTags" :key="'atag-'+tag.id" :label="tag.name" :value="tag.id" />
                                            </el-select>
                                            <span class="cpnormac_field_hint" v-if="!availableTags.length">No tags available</span>
                                        </div>
                                        <div class="cpnormac_field_group">
                                            <label class="cpnormac_field_label">Target Audience</label>
                                            <el-select v-model="actionForm.tagAudience" placeholder="Select subscriber segment" size="default" style="width:100%;">
                                                <el-option label="Who Opened This Email" value="opened">
                                                    <div class="cpnormac_option_custom"><i class="fas fa-envelope-open"></i><span>Who Opened This Email</span></div>
                                                </el-option>
                                                <el-option label="Who Clicked This Email" value="clicked">
                                                    <div class="cpnormac_option_custom"><i class="fas fa-mouse-pointer"></i><span>Who Clicked This Email</span></div>
                                                </el-option>
                                                <el-option label="Who Did Not Open This Email" value="not_opened">
                                                    <div class="cpnormac_option_custom"><i class="fas fa-envelope"></i><span>Who Did Not Open This Email</span></div>
                                                </el-option>
                                                <el-option label="Who Did Not Click This Email" value="not_clicked">
                                                    <div class="cpnormac_option_custom"><i class="fas fa-ban"></i><span>Who Did Not Click This Email</span></div>
                                                </el-option>
                                            </el-select>
                                        </div>
                                    </div>
                                    <div class="cpnormac_field_actions">
                                        <el-button type="primary" @click="executeAssignTags" :disabled="!actionForm.selectedTags.length || !actionForm.tagAudience" :loading="actionLoading.tags">Assign Tags</el-button>
                                    </div>
                                </div>
                            </div>
                            <div class="cpnormac_action_divider"></div>
                            <div class="cpnormac_action_section" v-loading="actionLoading.lists" element-loading-text="Assigning to list...">
                                <div class="cpnormac_section_header">
                                    <div class="cpnormac_section_icon cpnormac_list_icon"><i class="fas fa-list-ul"></i></div>
                                    <div class="cpnormac_section_title">
                                        <h3>Assign to List</h3>
                                        <p>Add subscribers to a list based on their engagement with this campaign</p>
                                    </div>
                                </div>
                                <div class="cpnormac_section_body">
                                    <div class="cpnormac_field_row">
                                        <div class="cpnormac_field_group">
                                            <label class="cpnormac_field_label">Select List</label>
                                            <el-select v-model="actionForm.selectedList" placeholder="Choose a list" size="default" style="width:100%;">
                                                <el-option v-for="list in availableLists" :key="'alist-'+list.id" :label="list.name" :value="list.id" />
                                            </el-select>
                                            <span class="cpnormac_field_hint" v-if="!availableLists.length">No lists available</span>
                                        </div>
                                        <div class="cpnormac_field_group">
                                            <label class="cpnormac_field_label">Target Audience</label>
                                            <el-select v-model="actionForm.listAudience" placeholder="Select subscriber segment" size="default" style="width:100%;">
                                                <el-option label="Who Opened This Email" value="opened">
                                                    <div class="cpnormac_option_custom"><i class="fas fa-envelope-open"></i><span>Who Opened This Email</span></div>
                                                </el-option>
                                                <el-option label="Who Clicked This Email" value="clicked">
                                                    <div class="cpnormac_option_custom"><i class="fas fa-mouse-pointer"></i><span>Who Clicked This Email</span></div>
                                                </el-option>
                                                <el-option label="Who Did Not Open This Email" value="not_opened">
                                                    <div class="cpnormac_option_custom"><i class="fas fa-envelope"></i><span>Who Did Not Open This Email</span></div>
                                                </el-option>
                                                <el-option label="Who Did Not Click This Email" value="not_clicked">
                                                    <div class="cpnormac_option_custom"><i class="fas fa-ban"></i><span>Who Did Not Click This Email</span></div>
                                                </el-option>
                                            </el-select>
                                        </div>
                                    </div>
                                    <div class="cpnormac_field_actions">
                                        <el-button type="primary" @click="executeAssignList" :disabled="!actionForm.selectedList || !actionForm.listAudience" :loading="actionLoading.lists">Assign to List</el-button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </el-tab-pane>
                </el-tabs>
            </div>
        </el-drawer>
    `,
  props: {
    visible: Boolean,
    campaignId: [Number, String],
    // availableTags: { type: Array, default: () => [] },
    // availableLists: { type: Array, default: () => [] },
  },
  setup(props, { emit }) {
    const activeTab = ref("stats");
    const isRefreshing = ref(false);
    const mapMetric = ref("cumulative");
    const availableTags = computed(() => campaign.availableTags || []);
    const availableLists = computed(() => campaign.availableLists || []);
    const campaign = reactive({
      name: "Loading...",
      status: "draft",
      stats: {},
      lists: [],
      tags: [],
      completion: 0,
      availableLists: [],
      availableTags: [],
    });
    const loading = reactive({
      stats: false,
      activity: false,
      recipients: false,
      template: false,
    });
    const activityData = ref([]);
    const recipientsData = ref([]);
    const template = reactive({
      name: "",
      subject: "",
      html: "",
      preheader: "",
    });
    const actions = reactive({ newTags: [] });
    const activityFilters = reactive({ search: "", type: "" });
    const activityPagination = reactive({
      currentPage: 1,
      pageSize: 20,
      total: 0,
    });
    const recipientsPagination = reactive({
      currentPage: 1,
      pageSize: 20,
      total: 0,
    });
    const recipientFilters = reactive({
      search: "",
      status: "",
      engagement: "",
      sortBy: "sent_at",
    });

    /* ── Action Tab State ── */
    const actionForm = reactive({
      selectedTags: [],
      tagAudience: "",
      selectedList: null,
      listAudience: "",
    });
    const actionLoading = reactive({ tags: false, lists: false });
    const isActionLoading = computed(
      () => actionLoading.tags || actionLoading.lists,
    );

    const handleRecipientsSort = ({ prop, order }) => {
      if (prop) {
        recipientFilters.sortBy = prop;
        recipientFilters.sortOrder = order === "ascending" ? "ASC" : "DESC";
        recipientsPagination.currentPage = 1;
        loadRecipients(1);
      }
    };
    const chartEngagement = ref(null);
    const chartHeatmap = ref(null);
    const chartDevice = ref(null);
    const chartGeo = ref(null);
    const chartWorldMap = ref(null);
    const chartClients = ref(null);
    let chartInstances = [];
    let mapDataStore = [];
    const chartAbVariantPie = ref(null);
    const chartAbCityBar = ref(null);
    const abVariantStats = ref(null);
    const abChartData = ref(null);
    const isVisible = computed({
      get: () => props.visible,
      set: (val) => emit("update:visible", val),
    });
    const formatNum = (num) => new Intl.NumberFormat().format(num || 0);
    const formatKey = (key) =>
      key.replace(/_/g, " ").replace(/\b\w/g, (l) => l.toUpperCase());
    const handleClose = () => {
      isVisible.value = false;
    };
    const disposeCharts = () => {
      chartInstances.forEach((c) => c.dispose());
      chartInstances = [];
    };
    const initDrawer = () => {
      loadCommonData();
      activeTab.value = "stats";
      loadTabData("stats");
    };
    const refreshAllData = async () => {
      isRefreshing.value = true;
      try {
        await loadCommonData();
        await loadTabData(activeTab.value);
      } finally {
        isRefreshing.value = false;
      }
    };
    const handleTabClick = (tab) => loadTabData(tab.paneName);
    const loadTabData = async (tabName) => {
      if (tabName === "actions") return;
      if (loading[tabName]) return;
      loading[tabName] = true;
      try {
        if (tabName === "stats") await loadCharts();
        else if (tabName === "activity") await loadActivity(1);
        else if (tabName === "recipients") await loadRecipients(1);
        else if (tabName === "template") await loadTemplate();
      } catch (e) {
        console.error(`Error loading ${tabName}:`, e);
        ElNotification({
          title: "Error",
          message: `Failed to load ${tabName} data`,
          type: "error",
          duration: 3000,
          position: "bottom-right",
        });
      } finally {
        loading[tabName] = false;
      }
    };

    const loadCommonData = async () => {
      if (USE_REAL_ANALYTICS_DATA) {
        try {
          const formData = new URLSearchParams({
            action: "ccspmailer_admin_analytics_data",
            admin_analytics_action: "get_normal_campaign_analytics",
            nonce: ccspmailer_admin.nonce,
            campaign_id: props.campaignId,
          });
          const response = await fetch(
            ccspmailer_admin.ajax_url || "/wp-admin/admin-ajax.php",
            { method: "POST", body: formData },
          );
          const result = await response.json();
          if (result.success) {
            Object.assign(campaign, result.data);
            campaign.availableLists = result.data.available_lists || [];
            campaign.availableTags = result.data.available_tags || [];
          }
          else {
            console.error("Failed:", result.data);
            ElNotification({
              title: "Error",
              message: "Failed to load campaign data",
              type: "error",
              duration: 3000,
              position: "bottom-right",
            });
          }
        } catch (e) {
          console.error("Error:", e);
          ElNotification({
            title: "Error",
            message: "Failed to load campaign data",
            type: "error",
            duration: 3000,
            position: "bottom-right",
          });
        }
      } else {
        Object.assign(campaign, DUMMY_DATA.campaign);
      }
    };
    const loadCharts = async () => {
      if (USE_REAL_ANALYTICS_DATA) {
        try {
          const formData = new URLSearchParams({
            action: "ccspmailer_admin_analytics_data",
            admin_analytics_action: "get_campaign_charts",
            nonce: ccspmailer_admin.nonce,
            campaign_id: props.campaignId,
            days: 7,
          });
          const response = await fetch(ccspmailer_admin.ajax_url, {
            method: "POST",
            body: formData,
          });
          const res = await response.json();
          if (res.success && res.data) {
            await nextTick();
            disposeCharts();
            const data = res.data;
            initEngagementChart(data.engagement);
            initDeviceChart(data.devices);
            initWorldMapChart(data.worldMap);
            initGeoChart(data.geo);
            initHeatmapChart(data.heatmap);
            initClientsChart(data.clients);
            if (data.abVariantGeoDist) {
              abVariantStats.value = data.abVariantGeoDist;
              abChartData.value = data.abVariantGeoDist;
              initAbVariantPieChart(data.abVariantGeoDist);
              initAbCityBarChart(data.abVariantGeoDist);
            }
          }
        } catch (e) {
          console.error("Error loading charts:", e);
        }
      } else {
        let data = DUMMY_DATA.charts;
        if (data) {
          disposeCharts();
          mapDataStore = data.worldMapEnhanced;
          initEngagementChart(data.engagement);
          initDeviceChart(data.devices);
          initWorldMapChart(data.worldMapEnhanced);
          initGeoChart(data.geo);
          initHeatmapChart(data.heatmap);
          initClientsChart(data.clients);
          initAbVariantPieChart(data.abVariantGeoDist);
          initAbCityBarChart(data.abVariantGeoDist);
        }
      }
    };
    const loadActivity = async (page = 1) => {
      if (USE_REAL_ANALYTICS_DATA) {
        try {
          const formData = new URLSearchParams({
            action: "ccspmailer_admin_analytics_data",
            admin_analytics_action: "get_campaign_activity",
            nonce: ccspmailer_admin.nonce,
            campaign_id: props.campaignId,
            page: page,
            per_page: activityPagination.pageSize,
            search: activityFilters.search,
          });
          const response = await fetch(
            ccspmailer_admin.ajax_url || "/wp-admin/admin-ajax.php",
            { method: "POST", body: formData },
          );
          const result = await response.json();
          if (result.success) {
            activityData.value = result.data.data;
            activityPagination.total = result.data.pagination.total;
            activityPagination.currentPage = result.data.pagination.page;
          } else {
            activityData.value = [];
          }
        } catch (e) {
          console.error("Error:", e);
          activityData.value = [];
          throw e;
        }
      } else {
        activityData.value = DUMMY_DATA.activity;
        activityPagination.total = DUMMY_DATA.activity.length;
      }
    };
    const loadRecipients = async (page = 1) => {
      if (USE_REAL_ANALYTICS_DATA) {
        try {
          const formData = new URLSearchParams({
            action: "ccspmailer_admin_analytics_data",
            admin_analytics_action: "get_campaign_recipients",
            nonce: ccspmailer_admin.nonce,
            campaign_id: props.campaignId,
            page: page,
            per_page: recipientsPagination.pageSize,
            search: recipientFilters.search,
            engagement_filter: recipientFilters.engagement,
            sort_by: recipientFilters.sortBy,
            sort_order: recipientFilters.sortOrder,
          });
          const response = await fetch(
            ccspmailer_admin.ajax_url || "/wp-admin/admin-ajax.php",
            { method: "POST", body: formData },
          );
          const result = await response.json();
          if (result.success) {
            recipientsData.value = result.data.data;
            recipientsPagination.total = result.data.pagination.total;
            recipientsPagination.currentPage = result.data.pagination.page;
          } else {
            recipientsData.value = [];
          }
        } catch (e) {
          console.error("Error:", e);
          recipientsData.value = [];
          throw e;
        }
      } else {
        recipientsData.value = DUMMY_DATA.recipients;
        recipientsPagination.total = DUMMY_DATA.recipients.length;
      }
    };
    const loadTemplate = async () => {
      if (USE_REAL_ANALYTICS_DATA) {
        try {
          const formData = new URLSearchParams({
            action: "ccspmailer_admin_analytics_data",
            admin_analytics_action: "get_campaign_template",
            nonce: ccspmailer_admin.nonce,
            campaign_id: props.campaignId,
          });
          const response = await fetch(
            ccspmailer_admin.ajax_url || "/wp-admin/admin-ajax.php",
            { method: "POST", body: formData },
          );
          const result = await response.json();
          if (result.success) Object.assign(template, result.data);
        } catch (e) {
          console.error("Error:", e);
          throw e;
        }
      } else {
        Object.assign(template, DUMMY_DATA.template);
      }
    };

    /* ── Action Tab Methods ── */
    const executeAssignTags = async () => {
      if (!actionForm.selectedTags.length || !actionForm.tagAudience) return;
      actionLoading.tags = true;
      try {
        const formData = new URLSearchParams({
          action: "ccspmailer_admin_action",
          admin_action: "assign_tags_to_campaign_subscribers",
          nonce: ccspmailer_admin.nonce,
          campaign_id: props.campaignId,
          tag_ids: actionForm.selectedTags.join(","),
          audience: actionForm.tagAudience,
        });
        const response = await fetch(
          ccspmailer_admin.ajax_url || "/wp-admin/admin-ajax.php",
          { method: "POST", body: formData },
        );
        const result = await response.json();
        if (result.success) {
          ElNotification({
            title: "Success",
            message:
              (typeof result.data === "string"
                ? result.data
                : result.data?.message) || "Tags assigned successfully",
            type: "success",
            duration: 4000,
            position: "bottom-right",
          });
          actionForm.selectedTags = [];
          actionForm.tagAudience = "";
        } else {
          ElNotification({
            title: "Error",
            message:
              (typeof result.data === "string"
                ? result.data
                : result.data?.message) || "Failed to assign tags",
            type: "error",
            duration: 4000,
            position: "bottom-right",
          });
        }
      } catch (e) {
        console.error("Error assigning tags:", e);
        ElNotification({
          title: "Error",
          message: "An unexpected error occurred while assigning tags",
          type: "error",
          duration: 4000,
          position: "bottom-right",
        });
      } finally {
        actionLoading.tags = false;
      }
    };

    const executeAssignList = async () => {
      if (!actionForm.selectedList || !actionForm.listAudience) return;
      actionLoading.lists = true;
      try {
        const formData = new URLSearchParams({
          action: "ccspmailer_admin_action",
          admin_action: "assign_list_to_campaign_subscribers",
          nonce: ccspmailer_admin.nonce,
          campaign_id: props.campaignId,
          list_id: actionForm.selectedList,
          audience: actionForm.listAudience,
        });
        const response = await fetch(
          ccspmailer_admin.ajax_url || "/wp-admin/admin-ajax.php",
          { method: "POST", body: formData },
        );
        const result = await response.json();
        if (result.success) {
          ElNotification({
            title: "Success",
            message:
              (typeof result.data === "string"
                ? result.data
                : result.data?.message) ||
              "Subscribers assigned to list successfully",
            type: "success",
            duration: 4000,
            position: "bottom-right",
          });
          actionForm.selectedList = null;
          actionForm.listAudience = "";
        } else {
          ElNotification({
            title: "Error",
            message:
              (typeof result.data === "string"
                ? result.data
                : result.data?.message) || "Failed to assign list",
            type: "error",
            duration: 4000,
            position: "bottom-right",
          });
        }
      } catch (e) {
        console.error("Error assigning list:", e);
        ElNotification({
          title: "Error",
          message: "An unexpected error occurred while assigning list",
          type: "error",
          duration: 4000,
          position: "bottom-right",
        });
      } finally {
        actionLoading.lists = false;
      }
    };

    const initEngagementChart = (data) => {
      if (!chartEngagement.value || !data) return;
      const chart = echarts.init(chartEngagement.value);
      chartInstances.push(chart);
      chart.setOption({
        tooltip: {
          trigger: "axis",
          axisPointer: {
            type: "cross",
            label: {
              backgroundColor: "#6a7985",
              borderRadius: 4,
              padding: [4, 8],
            },
          },
        },
        legend: {
          data: ["Sent", "Opens", "Clicks"],
          bottom: "5%",
          textStyle: { fontSize: 12, color: "#475569" },
          itemGap: 20,
        },
        grid: {
          top: "10%",
          left: "4%",
          right: "8%",
          bottom: "10%",
          containLabel: true,
        },
        xAxis: {
          type: "category",
          boundaryGap: false,
          data: data.xAxis,
          axisLine: { lineStyle: { color: "#e5e7eb", width: 1 } },
          axisLabel: { fontSize: 11, color: "#64748b", margin: 8 },
          axisPointer: { lineStyle: { color: "#cbd5e1", type: "dashed" } },
        },
        yAxis: [
          {
            type: "value",
            name: "Count",
            position: "left",
            nameTextStyle: { color: "#475569", fontSize: 12, fontWeight: 500 },
            axisLabel: {
              fontSize: 11,
              color: "#64748b",
              formatter: (value) => Math.round(value),
            },
            splitLine: { lineStyle: { type: "dashed", color: "#e5e7eb" } },
            axisLine: { lineStyle: { color: "#cbd5e1" } },
          },
          {
            type: "value",
            name: "Clicks",
            position: "right",
            nameTextStyle: { color: "#475569", fontSize: 12, fontWeight: 500 },
            axisLabel: {
              fontSize: 11,
              color: "#64748b",
              formatter: (value) => Math.round(value),
            },
            splitLine: { show: false },
            axisLine: { lineStyle: { color: "#3b82f6" } },
          },
        ],
        series: [
          {
            name: "Sent",
            type: "line",
            data: data.sent,
            smooth: true,
            yAxisIndex: 0,
            lineStyle: { width: 2, color: "#94a3b8" },
            itemStyle: {
              color: "#94a3b8",
              borderWidth: 2,
              borderColor: "#ffffff",
            },
            areaStyle: {
              color: {
                type: "linear",
                x: 0,
                y: 0,
                x2: 0,
                y2: 1,
                colorStops: [
                  { offset: 0, color: "rgba(148,163,184,0.3)" },
                  { offset: 1, color: "rgba(148,163,184,0)" },
                ],
              },
            },
          },
          {
            name: "Opens",
            type: "line",
            data: data.opens,
            smooth: true,
            yAxisIndex: 0,
            lineStyle: { width: 2.5, color: "#10b981" },
            itemStyle: {
              color: "#10b981",
              borderWidth: 2,
              borderColor: "#ffffff",
            },
            areaStyle: {
              color: {
                type: "linear",
                x: 0,
                y: 0,
                x2: 0,
                y2: 1,
                colorStops: [
                  { offset: 0, color: "rgba(16,185,129,0.2)" },
                  { offset: 1, color: "rgba(16,185,129,0.05)" },
                ],
              },
            },
            markPoint: {
              data: [
                { type: "max", name: "Peak", itemStyle: { color: "#059669" } },
                { type: "min", name: "Low", itemStyle: { color: "#d1fae5" } },
              ],
            },
          },
          {
            name: "Clicks",
            type: "line",
            data: data.clicks,
            smooth: true,
            yAxisIndex: 1,
            lineStyle: { width: 2.5, color: "#3b82f6" },
            itemStyle: {
              color: "#3b82f6",
              borderWidth: 2,
              borderColor: "#ffffff",
            },
            areaStyle: {
              color: {
                type: "linear",
                x: 0,
                y: 0,
                x2: 0,
                y2: 1,
                colorStops: [
                  { offset: 0, color: "rgba(59,130,246,0.15)" },
                  { offset: 1, color: "rgba(59,130,246,0)" },
                ],
              },
            },
            markPoint: {
              data: [
                {
                  type: "max",
                  name: "Max Clicks",
                  itemStyle: { color: "#1d4ed8" },
                },
              ],
            },
          },
        ],
      });
    };
    const initDeviceChart = (data) => {
      if (!chartDevice.value) return;
      const chart = echarts.init(chartDevice.value);
      chartInstances.push(chart);
      if (!data || !data.devices || data.devices.length === 0) {
        chart.setOption({
          graphic: {
            elements: [
              {
                type: "text",
                style: {
                  text: "No Data Available",
                  fill: "#cbd5e1",
                  fontSize: 14,
                },
                left: "center",
                top: "center",
              },
            ],
          },
        });
        return;
      }
      const deviceColors = {
        Desktop: "#3b82f6",
        Mobile: "#10b981",
        Tablet: "#f59e0b",
      };
      const innerSeries = {
        name: "Device Breakdown",
        type: "pie",
        selectedMode: "single",
        radius: [0, "35%"],
        center: ["50%", "50%"],
        label: { position: "inner", fontSize: 12, fontWeight: "bold" },
        labelLine: { show: false },
        data: data.devices.map((d) => ({
          value: d.value,
          name: d.name,
          itemStyle: { color: deviceColors[d.name] },
        })),
      };
      const outerSeries = {
        name: "Countries by Device",
        type: "pie",
        radius: ["40%", "70%"],
        center: ["50%", "50%"],
        labelLine: { length: 10 },
        label: { formatter: "{b}\n{d}%", fontSize: 10 },
        data: data.countries.map((c) => ({
          value: c.value,
          name: `${c.name} (${c.device})`,
          itemStyle: { color: deviceColors[c.device], opacity: 0.7 },
        })),
      };
      chart.setOption({
        tooltip: { trigger: "item" },
        legend: {
          orient: "horizontal",
          top: "95%",
          data: data.devices.map((d) => d.name),
        },
        series: [innerSeries, outerSeries],
      });
    };

    const COUNTRY_CODE_MAP = {
      "United States": "US",
      "United Kingdom": "GB",
      Canada: "CA",
      Australia: "AU",
      Germany: "DE",
      India: "IN",
      France: "FR",
      Japan: "JP",
      Brazil: "BR",
      Mexico: "MX",
    };
    let currentMapLevel = "world";
    let countrySpecificCitiesDataStore = {};
    const getCityDataForCountry = (countryCode) => {
      if (countryCode === "IN") return DUMMY_DATA.charts.indianCities;
      return [];
    };
    const buildCityBadges = (cityData) => {
      if (!cityData || !cityData.length) return "";
      const sorted = [...cityData]
        .sort((a, b) => b.opens + b.clicks - (a.opens + a.clicks))
        .slice(0, 12);
      let html = `<div style="margin-top:8px;"><div style="font-size:11px;font-weight:600;color:#6b7280;margin-bottom:6px;"><i class="fas fa-map-marker-alt" style="margin-right:4px;"></i>Cities</div><div style="display:flex;flex-wrap:wrap;gap:6px;">`;
      sorted.forEach((city) => {
        html += `<span style="display:inline-flex;align-items:center;gap:6px;padding:4px 8px;background:#f3f4f6;border:1px solid #e5e7eb;border-radius:999px;font-size:11px;color:#374151;"><i class="fas fa-city" style="color:#6b7280;font-size:10px;"></i><span>${city.name}</span><span style="color:#9ca3af;">|</span><span style="color:#10b981;">O:${formatNum(city.opens)}</span><span style="color:#3b82f6;">C:${formatNum(city.clicks)}</span></span>`;
      });
      html += `</div></div>`;
      return html;
    };
    const mapCache = new Map();
    const loadMap = async (mapName, url) => {
      if (echarts.getMap(mapName)) return true;
      if (mapCache.has(mapName)) {
        echarts.registerMap(mapName, mapCache.get(mapName));
        return true;
      }
      const chartInstance = echarts.getInstanceByDom(chartWorldMap.value);
      if (chartInstance) chartInstance.showLoading();
      try {
        const res = await fetch(url);
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        const geoJSON = await res.json();
        mapCache.set(mapName, geoJSON);
        echarts.registerMap(mapName, geoJSON);
        if (chartInstance) chartInstance.hideLoading();
        return true;
      } catch (err) {
        if (chartInstance) chartInstance.hideLoading();
        console.error("[Map] Error loading:", mapName, err);
        return false;
      }
    };
    const renderWorldMap = (mapData, level = "world") => {
        if (!chartWorldMap.value) return;

        const chart = echarts.getInstanceByDom(chartWorldMap.value) || echarts.init(chartWorldMap.value);
        const css = getComputedStyle(document.documentElement);

        const COLORS = {
            opens: "#10b981",
            clicks: "#3b82f6",
            background: css.getPropertyValue("--cprtdb-chart-bg").trim(),
            land: css.getPropertyValue("--cprtdb-map-land").trim(),
            border: css.getPropertyValue("--cprtdb-map-border").trim(),
            hover: css.getPropertyValue("--cprtdb-map-hover").trim(),
            tooltipBg: css.getPropertyValue("--cprtdb-map-tooltip-bg").trim(),
            tooltipBorder: css.getPropertyValue("--cprtdb-map-tooltip-border").trim(),
            tooltipText: css.getPropertyValue("--cprtdb-map-tooltip-text").trim(),
            tooltipMuted: css.getPropertyValue("--cprtdb-map-tooltip-muted").trim(),
            tooltipDivider: css.getPropertyValue("--cprtdb-map-tooltip-divider").trim(),
            label: css.getPropertyValue("--cprtdb-map-label").trim(),
        };

        const valKey = mapMetric.value === "opens" ? "opens" : "clicks";
        const color = mapMetric.value === "opens" ? COLORS.opens : COLORS.clicks;

        const topData = [...mapData]
            .sort((a, b) => (b[valKey] || 0) - (a[valKey] || 0))
            .slice(0, 5)
            .map(d => ({ name: d.name, value: [...d.coord, d[valKey] || 0] }));

        const baseScatter = {
            type: "scatter",
            coordinateSystem: "geo",
            data: mapData.map(d => ({ name: d.name, value: [...d.coord, d[valKey] || 0] })),
            symbolSize: val => Math.min(Math.sqrt(val[2]) / 8 + 4, 25),
            itemStyle: { color, opacity: 0.8 }
        };

        const pulseLayer = {
            type: "effectScatter",
            coordinateSystem: "geo",
            data: topData,
            symbolSize: 16,
            rippleEffect: { brushType: "stroke", scale: 4, period: 4 },
            itemStyle: { color, shadowBlur: 15, shadowColor: color }
        };

        chart.setOption({
            backgroundColor: COLORS.background,
            geo: {
                map: level === "world" ? "world" : level,
                roam: true,
                zoom: level === "world" ? 1.1 : 1.6,
                itemStyle: { areaColor: COLORS.land, borderColor: COLORS.border, borderWidth: 0.5 },
                label: { show: false },
                emphasis: {
                    label: { show: true, color: COLORS.label, fontSize: 11, fontWeight: "600" },
                    itemStyle: { areaColor: COLORS.hover, borderColor: "#3b82f6", borderWidth: 1.5 }
                }
            },
            tooltip: {
                trigger: "item",
                appendToBody: true,
                backgroundColor: COLORS.tooltipBg,
                borderColor: COLORS.tooltipBorder,
                borderWidth: 1,
                extraCssText: "box-shadow:0 10px 25px rgba(0,0,0,.18);border-radius:8px;z-index:9999999;",
                textStyle: { color: COLORS.tooltipText, fontSize: 12 },
                padding: [10, 12],
                formatter: params => {
                    if (!params.value) return "";
                    const obj = mapData.find(d => d.name === params.name);
                    if (!obj) return params.name;
                    const opens = formatNum(obj.opens || 0);
                    const clicks = formatNum(obj.clicks || 0);
                    const total = formatNum((obj.opens || 0) + (obj.clicks || 0));
                    return `<div style="min-width:260px;max-width:520px;"><div style="font-weight:600;font-size:13px;margin-bottom:8px;color:${COLORS.tooltipText};"><i class="fas fa-globe" style="margin-right:6px;color:${COLORS.tooltipMuted};"></i>${params.name}</div><div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:8px;"><span style="background:#ecfdf5;color:#10b981;padding:4px 8px;border-radius:6px;font-size:11px;font-weight:600;">Opens: ${opens}</span><span style="background:#eff6ff;color:#3b82f6;padding:4px 8px;border-radius:6px;font-size:11px;font-weight:600;">Clicks: ${clicks}</span><span style="background:#fef3c7;color:#d97706;padding:4px 8px;border-radius:6px;font-size:11px;font-weight:600;">Total: ${total}</span></div>${buildCityBadges(obj.cities)}<div style="margin-top:8px;font-size:10px;color:${COLORS.tooltipMuted};border-top:1px solid ${COLORS.tooltipDivider};padding-top:6px;">${level === "world" ? "Click to drill down" : "Click empty area to reset"}</div></div>`;
                }
            },
            series: [baseScatter, pulseLayer],
            animation: true,
            animationDuration: 600,
            animationEasing: "cubicOut"
        });
    };

    const initWorldMapChart = (data) => {
      if (!chartWorldMap.value) return;
      const chart = echarts.init(chartWorldMap.value);
      chartInstances.push(chart);
      mapDataStore = data;
      loadMap(
        "world",
        ccspmailer_admin.plugin_url + "assets/maps/world2.json",
      ).then((success) => {
        if (success) renderWorldMap(mapDataStore, "world");
      });
      chart.on("click", async (params) => {
        if (!params.name || currentMapLevel !== "world") return;
        const countryName = params.name;
        const countryCode = COUNTRY_CODE_MAP[countryName];
        if (!countryCode) return;
        const cityData = getCityDataForCountry(countryCode);
        if (!cityData || cityData.length === 0) return;
        const mapUrl =
          ccspmailer_admin.plugin_url +
          `assets/maps/countries/${countryCode}.json`;
        const mapLoaded = await loadMap(countryCode, mapUrl);
        countrySpecificCitiesDataStore[countryCode] = cityData;
        currentMapLevel = countryCode;
        if (!mapLoaded) {
          renderWorldMap(cityData, "city-list");
          return;
        }
        chart.setOption({ geo: { zoom: 1.2 } });
        setTimeout(() => {
          renderWorldMap(cityData, countryCode);
          chart.setOption({ geo: { zoom: 1.6 } });
        }, 200);
      });
      chart.getZr().on("click", (event) => {
        if (!event.target && currentMapLevel !== "world") {
          currentMapLevel = "world";
          chart.setOption({ geo: { zoom: 1.1 } });
          renderWorldMap(mapDataStore, "world");
        }
      });
    };
    const updateWorldMap = () => {
      const chart = chartInstances.find(
        (c) => c.getDom() === chartWorldMap.value,
      );
      if (chart && mapDataStore.length) {
        if (currentMapLevel === "world") renderWorldMap(mapDataStore, "world");
        else {
          const cityData = countrySpecificCitiesDataStore[currentMapLevel];
          if (cityData && cityData.length > 0)
            renderWorldMap(cityData, currentMapLevel);
        }
      }
    };
    const initGeoChart = (data) => {
      if (!chartGeo.value || !data) return;
      const chart = echarts.init(chartGeo.value);
      chartInstances.push(chart);
      chart.setOption({
        tooltip: { trigger: "axis", axisPointer: { type: "shadow" } },
        grid: {
          top: "10%",
          left: "3%",
          right: "10%",
          bottom: "10%",
          containLabel: true,
        },
        xAxis: { type: "value" },
        yAxis: { type: "category", data: data.map((d) => d.country) },
        series: [
          {
            type: "bar",
            data: data.map((d) => d.value),
            itemStyle: { color: "#3b82f6", borderRadius: [0, 4, 4, 0] },
          },
        ],
      });
    };
    const initHeatmapChart = (data) => {
        if (!chartHeatmap.value || !data) return;
        const chart = echarts.init(chartHeatmap.value);
        chartInstances.push(chart);
        const css = getComputedStyle(document.documentElement);
        const hours = Array.from({ length: 24 }, (_, i) => i + ":00");
        const days = ["Sun", "Mon", "Tue", "Wed", "Thu", "Fri", "Sat"];

        chart.setOption({
            backgroundColor: "transparent",
            tooltip: {
                position: "top",
                backgroundColor: css.getPropertyValue("--cprtdb-heatmap-tooltip-bg").trim(),
                borderColor: css.getPropertyValue("--cprtdb-heatmap-tooltip-border").trim(),
                borderWidth: 1,
                textStyle: { color: css.getPropertyValue("--cprtdb-heatmap-tooltip-text").trim() },
                extraCssText: "border-radius:8px;padding:10px;",
                formatter: params => `<div style="font-weight:600;margin-bottom:6px;"><i class="fas fa-chart-bar" style="margin-right:6px;color:#3b82f6;"></i>Activity</div><div><b>${days[params.data[1]]}</b> at <b>${hours[params.data[0]]}</b></div><div style="margin-top:6px;">Value: <b>${params.data[2]}</b></div>`
            },
            grid: { top: "10%", left: "6%", right: "4%", bottom: "18%", containLabel: true },
            xAxis: {
                type: "category",
                data: hours,
                splitArea: { show: true },
                axisLabel: { color: css.getPropertyValue("--cprtdb-heatmap-axis").trim(), fontSize: 10 },
                axisLine: { lineStyle: { color: css.getPropertyValue("--cprtdb-heatmap-axis-line").trim() } },
                axisTick: { show: false }
            },
            yAxis: {
                type: "category",
                data: days,
                splitArea: { show: true },
                axisLabel: { color: css.getPropertyValue("--cprtdb-heatmap-axis").trim(), fontSize: 11, fontWeight: 500 },
                axisLine: { lineStyle: { color: css.getPropertyValue("--cprtdb-heatmap-axis-line").trim() } },
                axisTick: { show: false }
            },
            visualMap: {
                min: 0,
                max: Math.max(...data.map(d => d[2] || 0), 10),
                calculable: true,
                orient: "horizontal",
                left: "center",
                bottom: "2%",
                itemWidth: 12,
                itemHeight: 100,
                text: ["High", "Low"],
                textStyle: { color: css.getPropertyValue("--cprtdb-heatmap-visual-text").trim(), fontSize: 11 },
                inRange: {
                    color: [
                        css.getPropertyValue("--cprtdb-heatmap-c1").trim(),
                        css.getPropertyValue("--cprtdb-heatmap-c2").trim(),
                        css.getPropertyValue("--cprtdb-heatmap-c3").trim(),
                        css.getPropertyValue("--cprtdb-heatmap-c4").trim(),
                        css.getPropertyValue("--cprtdb-heatmap-c5").trim(),
                        css.getPropertyValue("--cprtdb-heatmap-c6").trim(),
                        css.getPropertyValue("--cprtdb-heatmap-c7").trim()
                    ]
                }
            },
            series: [{
                name: "Activity",
                type: "heatmap",
                data,
                itemStyle: {
                    borderColor: css.getPropertyValue("--cprtdb-heatmap-cell-border").trim(),
                    borderWidth: 2,
                    borderRadius: 4
                },
                emphasis: {
                    itemStyle: {
                        borderColor: css.getPropertyValue("--cprtdb-heatmap-hover-border").trim(),
                        borderWidth: 2,
                        shadowBlur: 10,
                        shadowColor: css.getPropertyValue("--cprtdb-heatmap-shadow").trim()
                    }
                },
                progressive: 1000,
                animationDuration: 800
            }]
        });

        window.addEventListener("resize", () => chart.resize());
    };
    const initClientsChart = (data) => {
      if (!chartClients.value || !data) return;
      const chart = echarts.init(chartClients.value);
      chartInstances.push(chart);
      chart.setOption({
        tooltip: { trigger: "item" },
        legend: {
          orient: "horizontal",
          top: "95%",
          textStyle: { color: "#475569" },
        },
        series: [
          {
            type: "pie",
            radius: "60%",
            data: data,
            emphasis: { itemStyle: { shadowBlur: 10 } },
          },
        ],
      });
    };
    const initAbVariantPieChart = (data) => {
      if (!chartAbVariantPie.value || !data) return;
      const chart = echarts.init(chartAbVariantPie.value);
      chartInstances.push(chart);
      const truncate = (str, max = 18) => {
        if (!str) return "";
        return str.length > max ? str.substring(0, max) + "…" : str;
      };
      if (!data.innerSeries || data.innerSeries.length === 0) {
        chart.setOption({
          graphic: {
            elements: [
              {
                type: "text",
                style: {
                  text: "No A/B Test Data",
                  fill: "#cbd5e1",
                  fontSize: 14,
                },
                left: "center",
                top: "center",
              },
            ],
          },
        });
        return;
      }
      chart.setOption({
        backgroundColor: "transparent",
        tooltip: {
          trigger: "item",
          appendToBody: true,
          backgroundColor: "#ffffff",
          borderColor: "#e5e7eb",
          borderWidth: 1,
          extraCssText:
            "box-shadow:0 10px 25px rgba(0,0,0,0.08); border-radius:8px;",
          textStyle: { color: "#111827", fontSize: 12 },
          padding: [10, 12],
          formatter: (params) => {
            if (!params.data) return "";
            const dataObj = data.countryDataMap[params.name] || {};
            const opens = dataObj.opens || 0;
            const clicks = dataObj.clicks || 0;
            const total = dataObj.total || params.value;
            return `<div style="min-width:260px;"><div style="font-weight:600;font-size:13px;margin-bottom:8px;">${params.name}</div><div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:8px;"><span style="background:#ecfdf5;color:#10b981;padding:4px 8px;border-radius:6px;font-size:11px;font-weight:600;">Opens: ${formatNum(opens)}</span><span style="background:#eff6ff;color:#3b82f6;padding:4px 8px;border-radius:6px;font-size:11px;font-weight:600;">Clicks: ${formatNum(clicks)}</span><span style="background:#fef3c7;color:#d97706;padding:4px 8px;border-radius:6px;font-size:11px;font-weight:600;">Total: ${formatNum(total)}</span></div><div style="font-size:10px;color:#9ca3af;border-top:1px solid #f1f5f9;padding-top:6px;">Open Rate: ${dataObj.delivered > 0 ? ((opens / dataObj.delivered) * 100).toFixed(1) : 0}%</div></div>`;
          },
        },
        legend: {
          orient: "horizontal",
          left: "2%",
          top: "95%",
          itemGap: 10,
          formatter: (name) => truncate(name, 22),
          textStyle: { fontSize: 11, color: "#475569" },
          tooltip: { show: true },
          data: (data.legendData || []).map(
            (item) => item.fullName || item.name,
          ),
        },
        series: [
          {
            name: "Subject Variants",
            type: "pie",
            selectedMode: "single",
            radius: [0, "32%"],
            center: ["50%", "50%"],
            label: {
              position: "inner",
              fontSize: 11,
              fontWeight: 600,
              formatter: (p) => truncate(p.name, 10),
            },
            labelLine: { show: false },
            data: data.innerSeries || [],
            emphasis: {
              itemStyle: { shadowBlur: 15, shadowColor: "rgba(0,0,0,0.15)" },
            },
          },
          {
            name: "Geographic Distribution",
            type: "pie",
            radius: ["42%", "70%"],
            center: ["50%", "50%"],
            avoidLabelOverlap: true,
            labelLine: { length: 8, length2: 6 },
            label: {
              formatter: (p) => `${truncate(p.name, 14)}\n${p.percent}%`,
              fontSize: 10,
              color: "#475569",
            },
            data: data.outerSeries || [],
            emphasis: {
              itemStyle: { shadowBlur: 15, shadowColor: "rgba(0,0,0,0.15)" },
            },
          },
        ],
        animation: true,
        animationDuration: 600,
        animationEasing: "cubicOut",
      });
    };
    const initAbCityBarChart = (data) => {
      if (!chartAbCityBar.value || !data || !data.cityChartData) return;
      const chart = echarts.init(chartAbCityBar.value);
      chartInstances.push(chart);
      const cityData = data.cityChartData;
      if (!cityData.yAxis || cityData.yAxis.length === 0) {
        chart.setOption({
          graphic: {
            elements: [
              {
                type: "text",
                style: { text: "No City Data", fill: "#cbd5e1", fontSize: 14 },
                left: "center",
                top: "center",
              },
            ],
          },
        });
        return;
      }
      chart.setOption({
        tooltip: {
          trigger: "axis",
          axisPointer: { type: "shadow" },
          backgroundColor: "#ffffff",
          borderColor: "#e5e7eb",
          borderWidth: 1,
          extraCssText:
            "box-shadow:0 10px 25px rgba(0,0,0,0.08); border-radius:8px;",
          textStyle: { color: "#111827", fontSize: 12 },
          padding: [10, 12],
        },
        grid: {
          top: "10%",
          left: "15%",
          right: "10%",
          bottom: "10%",
          containLabel: true,
        },
        legend: { data: cityData.series.map((s) => s.name), top: "95%" },
        xAxis: {
          type: "value",
          axisLine: { lineStyle: { color: "#e5e7eb" } },
          axisLabel: { fontSize: 11, color: "#64748b" },
          splitLine: { lineStyle: { color: "#f1f5f9", type: "dashed" } },
        },
        yAxis: {
          type: "category",
          data: cityData.yAxis,
          axisLine: { lineStyle: { color: "#e5e7eb" } },
          axisLabel: { fontSize: 11, color: "#475569", fontWeight: 500 },
          axisTick: { show: false },
        },
        series: cityData.series.map((s) => ({
          ...s,
          type: "bar",
          barGap: "30%",
          borderRadius: [0, 4, 4, 0],
          emphasis: {
            focus: "series",
            itemStyle: {
              opacity: 1,
              shadowBlur: 10,
              shadowColor: "rgba(0, 0, 0, 0.2)",
            },
          },
        })),
        animation: true,
        animationDuration: 600,
        animationEasing: "cubicOut",
      });
    };

    const showSubscriberDetail = (row) => {
      const html = `<div style="text-align:left;"><p><strong>Name:</strong> ${row.name}</p><p><strong>Email:</strong> ${row.email}</p><p><strong>Status:</strong> ${row.status}</p><p><strong>Opens:</strong> ${row.opens}</p><p><strong>Clicks:</strong> ${row.clicks}</p></div>`;
      ElMessageBox.alert(html, "Subscriber Details", {
        dangerouslyUseHTMLString: true,
        confirmButtonText: "Close",
      });
    };
    const resendEmail = async (row) => {
      try {
        await ElMessageBox.confirm(
          `Resend campaign to ${row.email}?`,
          "Confirm Resend",
          { type: "warning" },
        );
        const formData = new URLSearchParams({
          action: "ccspmailer_admin_action",
          admin_action: "resend_campaign_email",
          nonce: ccspmailer_admin.nonce,
          campaign_id: props.campaignId,
          recipient_id: row.id,
        });
        const response = await fetch(
          window.ajaxurl || "/wp-admin/admin-ajax.php",
          { method: "POST", body: formData },
        );
        const data = await response.json();
        if (data.success) {
          ElNotification({
            title: "Success",
            message: "Email queued for resending",
            type: "success",
          });
          await loadRecipients(recipientsPagination.currentPage);
        } else {
          ElNotification({
            title: "Error",
            message: data.data || "Failed to resend email",
            type: "error",
          });
        }
      } catch (e) {}
    };
    const getEventIcon = (type) => {
      const map = {
        Open: "fas fa-envelope-open",
        Click: "fas fa-mouse-pointer",
        Bounce: "fas fa-exclamation-triangle",
        Unsubscribe: "fas fa-user-minus",
      };
      return map[type] || "fas fa-envelope";
    };
    const getAvatarColor = (email) => {
      if (!email) return "#6b7280";
      const colors = ["#3b82f6", "#10b981", "#f59e0b", "#ef4444", "#8b5cf6"];
      return colors[email.charCodeAt(0) % colors.length];
    };
    const handleActivityPageChange = (page) => {
      activityPagination.currentPage = page;
      loadActivity(page);
    };
    const handleRecipientsPageChange = (page) => {
      recipientsPagination.currentPage = page;
      loadRecipients(page);
    };
    const handleRecipientsSearch = () => {
      recipientsPagination.currentPage = 1;
      loadRecipients(1);
    };
    const exportData = () => {
      ElNotification({
        title: "Info",
        message: "Export feature coming soon",
        type: "info",
        duration: 3000,
      });
    };

    return {
      isVisible,
      activeTab,
      campaign,
      loading,
      isRefreshing,
      mapMetric,
      chartEngagement,
      chartHeatmap,
      chartDevice,
      chartGeo,
      chartWorldMap,
      chartClients,
      activityData,
      recipientsData,
      template,
      actions,
      activityFilters,
      recipientFilters,
      activityPagination,
      recipientsPagination,
      handleClose,
      initDrawer,
      handleTabClick,
      refreshAllData,
      exportData,
      formatNum,
      formatKey,
      getEventIcon,
      getAvatarColor,
      handleRecipientsSort,
      handleActivityPageChange,
      handleRecipientsPageChange,
      handleRecipientsSearch,
      showSubscriberDetail,
      resendEmail,
      updateWorldMap,
      chartAbVariantPie,
      chartAbCityBar,
      abVariantStats,
      abChartData,
      actionForm,
      actionLoading,
      isActionLoading,
      executeAssignTags,
      executeAssignList,
      availableTags,
      availableLists,
    };
  },
};


// Campaign report drawer component new added on 07-august 2026
const CampaignReportsDrawer = {
template: `
  <el-drawer
    :model-value="visible"
    direction="rtl"
    size="100%"
    :before-close="handleClose"
    :destroy-on-close="true"
    custom-class="ccsp-campaign-reports-drawer"
  >
    <template #header>
      <div class="cpcnr-drawer-header-content">
        <div class="cpcnr-header-info">
          <img v-if="logoUrl" :src="logoUrl" alt="Logo" class="cpcnr-logo" />
          <span class="cpcnr-campaign-name">
            {{ campaign?.name || campaignName || 'Campaign Reports' }}
          </span>
          <el-tag
            v-if="campaign?.status"
            :type="getStatusType(campaign.status)"
            size="small"
            effect="dark"
            class="cpcnr-status-badge"
          >
            <i :class="getStatusIcon(campaign.status)" class="cpcnr-status-icon"></i>
            {{ formatStatus(campaign.status) }}
          </el-tag>
        </div>
      </div>
    </template>

    <div class="cpcnr-drawer-body">
      <CampaignReportsView
        :campaign-id="campaignId"
        :campaign-name="campaignName"
        :campaign="campaign"
      />
    </div>
  </el-drawer>
`,
  props: {
    visible: Boolean,
    campaignId: [Number, String],
    campaignName: String,
    campaign: Object, // Added to support status and progress
    logoUrl: String,
  },
  emits: ["close"],
  components: {
    CampaignReportsView,
  },
  setup(props, { emit }) {
    const handleClose = () => {
      emit("close");
    };

    const getStatusType = (status) => {
      const map = {
        draft: 'info',
        running: 'primary',
        scheduled: 'warning',
        completed: 'success',
        paused: 'warning',
        failed: 'danger'
      };
      return map[status?.toLowerCase()] || 'info';
    };

    const getStatusIcon = (status) => {
      const map = {
        draft: 'fas fa-pen',
        running: 'fas fa-paper-plane',
        scheduled: 'fas fa-clock',
        completed: 'fas fa-check-circle',
        paused: 'fas fa-pause',
        failed: 'fas fa-times-circle'
      };
      return map[status?.toLowerCase()] || 'fas fa-circle';
    };

    const formatStatus = (status) => {
      if (!status) return '';
      return status.charAt(0).toUpperCase() + status.slice(1);
    };


    // Left most log change as on 25 sept 2026start

      // add near other refs in setup
      const isDarkMode = ref(false);
      const logoUrl = ref('');
      const placeholderLogo = (window.ccspmailer_admin && (window.ccspmailer_admin.ccspmailer_logo_placeholder || window.ccspmailer_admin.ccspmailer_logo_light)) || ''; // fallback

      // tiny debounce helper
      const debounce = (fn, wait = 120) => {
        let t = null;
        return (...args) => {
          clearTimeout(t);
          t = setTimeout(() => fn(...args), wait);
        };
      };

      // validate and set logo only if it loads
      const validateAndSetLogo = (url) => {
        if (!url) { logoUrl.value = placeholderLogo; return; }
        const img = new Image();
        img.onload = () => { logoUrl.value = url; };
        img.onerror = () => { logoUrl.value = placeholderLogo; };
        img.src = url;
      };

      const choosePreferredLogo = () => {
        // priority: explicit prop -> campaign brand/logo -> window admin dark/light -> generic fallback
        const admin = window.ccspmailer_admin || {};
        const campaignLogoFromData = props.campaign?.brand?.logo_url || props.campaign?.brand?.logo || props.campaign?.logo;
        const adminDark = admin.ccspmailer_logo_dark;
        const adminLight = admin.ccspmailer_logo_light || admin.ccspmailer_logo;
        const explicit = props.logoUrl || null;

        // ensure dark flag is up-to-date
        isDarkMode.value = document.documentElement.getAttribute('data-theme') === 'dark' || document.documentElement.classList.contains('dark');

        // pick candidate based on theme but keep fallback order
        const preferred = explicit
          || (isDarkMode.value ? campaignLogoFromData || adminDark || adminLight : campaignLogoFromData || adminLight || adminDark)
          || placeholderLogo;
        return preferred;
      };

      const updateLogo = debounce(() => {
        try {
          const url = choosePreferredLogo();
          validateAndSetLogo(url);
        } catch (e) {
          logoUrl.value = placeholderLogo;
        }
      }, 150);

      // observe theme changes on <html> and also watch props
      let themeObserver = null;

      onMounted(() => {
        updateLogo();
        themeObserver = new MutationObserver(() => updateLogo());
        themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme', 'class'] });
      });

      onBeforeUnmount(() => {
        if (themeObserver) themeObserver.disconnect();
      });

      // react to campaign or explicit prop changes
      watch(() => props.campaign, updateLogo, { deep: true });
      watch(() => props.logoUrl, updateLogo);


    // Left most logo change as on 25sept 2026 Ends 

    return { 
      handleClose, 
      getStatusType, 
      getStatusIcon, 
      formatStatus ,
        isDarkMode,
      logoUrl,
    };
  },
};


/**
 * Main Campaigns Manager Component
 */
const CampaignsManager = {
  template: `
        <div class="ccsp-campaigns-manager-wrapper">
             <!--  NEW: PROFESSIONAL HEADER -->
            <div class="ccsp-campaigns-header">
                <div class="ccsp-campaigns-header-left">
                    <h1 class="ccsp-campaigns-page-title"><i class="fas fa-bullhorn"></i> Normal Campaigns</h1>
                    <p class="ccsp-campaigns-page-subtitle">Create, manage, and track the performance of Normal campaigns</p>
                </div>
                <el-button type="primary" @click="handleCreateCampaign" class="ccsp-header-action-btn"><i class="fas fa-plus"></i> Create Normal Campaign</el-button>
            </div>

            <!--  NEW: STATS CARDS ROW -->
            <el-row :gutter="16" class="ccsp-campaigns-stats-row">
                <el-col :xs="24" :sm="12" :md="6" v-for="card in statsCards" :key="card.title">
                    <el-card shadow="hover" class="ccsp-campaigns-stat-card">
                        <div class="ccsp-stat-content">
                            <div class="ccsp-stat-icon" :style="{ backgroundColor: card.bgColor, color: card.color }"><i :class="card.icon"></i></div>
                            <div class="ccsp-stat-info">
                                <div class="ccsp-stat-label">{{ card.title }}</div>
                                <div class="ccsp-stat-description">{{ card.description }}</div>
                                <div class="ccsp-stat-value">{{ card.value }}</div>
                            </div>
                        </div>
                    </el-card>
                </el-col>
            </el-row>

            <!-- EXISTING TOOLBAR - UPDATED STYLING -->
            <div class="ccsp-campaigns-toolbar">
                <div class="ccsp-campaigns-toolbar-left">
                    <el-input v-model="searchQuery" placeholder="Search campaigns by name or subject..." clearable @input="handleSearch" style="width: 380px;"><template #prefix><i class="fas fa-search"></i></template></el-input>
                    <el-select v-model="filterStatus" placeholder="Filter by status" clearable @change="handleFilterChange" style="width: 160px; margin-left: 12px;"><el-option label="All Status" value=""></el-option><el-option label="Draft" value="draft"></el-option><el-option label="Scheduled" value="scheduled"></el-option><el-option label="Queued" value="queued"></el-option><el-option label="Sending" value="sending"></el-option><el-option label="Sent" value="sent"></el-option><el-option label="Paused" value="paused"></el-option><el-option label="Cancelled" value="cancelled"></el-option></el-select>
                    <el-select v-model="filterType" placeholder="Filter by type" clearable @change="handleFilterChange" style="width: 160px; margin-left: 8px;"><el-option label="All Types" value=""></el-option><el-option label="Newsletter" value="newsletter"></el-option><el-option label="Promotional" value="promotional"></el-option><el-option label="Transactional" value="transactional"></el-option><el-option label="Drip" value="drip"></el-option><el-option label="Automation" value="automation"></el-option></el-select>
                </div>
                <div class="ccsp-campaigns-toolbar-right">
                    <el-button @click="refreshCampaigns"><i class="fas fa-sync-alt"></i> Refresh</el-button>
                    <el-button @click="handleExportCampaigns" :disabled="filteredCampaigns.length === 0"><i class="fas fa-download"></i> Export</el-button>
                </div>
            </div>

            <div v-if="loading" class="ccsp-loading-container"><div class="ccsp-spinner"><i class="fas fa-spinner fa-spin"></i></div><p>Loading campaigns...</p></div>
            <div v-if="!loading && filteredCampaigns.length === 0" class="ccsp-empty-state"><i class="fas fa-bullhorn"></i><h3>No Campaigns Found</h3><p>Create your first email campaign to get started.</p><el-button type="primary" @click="handleCreateCampaign"><i class="fas fa-plus"></i> Create Campaign</el-button></div>
            <div v-if="selectedCampaigns.length > 0" class="ccsp-bulk-actions-bar"><div class="bulk-info"><i class="fas fa-check-circle"></i> {{ selectedCampaigns.length }} campaign(s) selected</div><div class="bulk-actions"><el-button type="warning" size="medium" @click="handleBulkExport"><i class="fas fa-download"></i> Export Selected</el-button><el-button type="danger" size="medium" @click="handleBulkDelete" :loading="bulkDeleteLoading"><i class="fas fa-trash-alt"></i> Delete Selected</el-button><el-button type="info" size="medium" @click="selectedCampaigns = []"><i class="fas fa-times"></i> Clear</el-button></div></div>

            <el-card v-if="!loading && filteredCampaigns.length > 0" class="ccsp-campaigns-table-card">
                <el-table :data="paginatedCampaigns" stripe style="width: 100%" height="auto" @selection-change="handleSelectionChange">
                    <el-table-column type="selection" width="50"></el-table-column>
                    <el-table-column prop="id" label="ID" width="70" align="center" sortable fixed="left"></el-table-column>
                    <el-table-column prop="name" label="Campaign" min-width="280" sortable fixed="left">
                        <template #default="{ row }">
                            <div class="ccsp-campaign-name-cell">
                                <div class="campaign-icon" :style="{ backgroundColor: getCampaignColor(row.status) }"><i class="fas fa-bullhorn"></i></div>
                                <div class="campaign-details">
                                    <div class="campaign-title">{{ row.name }}</div>
                                    <div class="campaign-type" :class="'type-' + row.email_types"><i :class="getTypeIcon(row.email_types)"></i> {{ formatType(row.email_types) }}</div>
                                    <span v-if="row.is_automation == 1" style="margin-left:8px;padding:6px 8px;background:rgb(237, 233, 254);color:rgb(109, 40, 217);border-radius:4px;font-size:16px;font-weight:600;display:inline-flex;align-items:center;gap:4px;line-height:1;"><el-tooltip content="This campaign is part of an automation workflow" placement="top"><i class="fas fa-robot"></i></el-tooltip></span>
                                </div>
                            </div>
                        </template>
                    </el-table-column>
                    <el-table-column label="Subject" min-width="240">
                        <template #default="scope">
                            <div class="ccsp-subject-wrapper">
                                <span v-for="item in formatSubject(scope.row.subject)" :key="item.variantLabel" class="ccsp-subject-chip" :style="{ '--chip-color': item.color }">
                                    <span class="ccsp-subject-label">{{ item.variantLabel }}</span>
                                    <span class="ccsp-subject-text" :title="item.fullText">{{ item.text }}</span>
                                    <span class="ccsp-subject-percentage">{{ item.percentage }}%</span>
                                </span>
                            </div>
                        </template>
                    </el-table-column>                          
                    <el-table-column label="Status" width="130" align="center"><template #default="{ row }"><el-tag :type="getStatusType(row.status)" effect="light"><i :class="getStatusIcon(row.status)"></i> {{ formatStatus(row.status) }}</el-tag></template></el-table-column>
                    <el-table-column label="Email Type" width="140" align="center"><template #default="{ row }"><el-tag size="small" effect="light"><i :class="getTypeIcon(row.email_types)"></i> {{ formatType(row.email_types) }}</el-tag></template></el-table-column>
                    <el-table-column label="Recipients" width="120" align="center"><template #default="{ row }"><div class="ccsp-recipient-count"><span class="count-number">{{ formatNumber(row.recipient_count) }}</span><span class="count-label">contacts</span></div></template></el-table-column>
                    <el-table-column label="Sent" width="100" align="center"><template #default="{ row }"><div v-if="row.sent_count > 0" class="ccsp-sent-count"><span class="count-number" v-if="row.sent_count > 0" style="font-weight: 700; color: #059669;">{{ formatNumber(row.sent_count) }}</span><span class="count-label" v-if="row.sent_count > 0">sent</span><span v-else style="color: #94a3b8;">—</span></div></template></el-table-column>
                    <el-table-column label="open count" width="100" align="center"><template #default="{ row }"><div v-if="row.open_count > 0" class="ccsp-open-count"><span class="count-number" v-if="row.open_count > 0" style="font-weight: 700; color: #059669;">{{ formatNumber(row.open_count) }}</span><span class="count-label" v-if="row.open_count > 0">opens</span><span v-else style="color: #94a3b8;">—</span></div></template></el-table-column>
                    <el-table-column label="Click count" width="100" align="center"><template #default="{ row }"><div v-if="row.click_count > 0" class="ccsp-click-count"><span class="count-number" v-if="row.click_count > 0" style="font-weight: 700; color: #059669;">{{ formatNumber(row.click_count) }}</span><span class="count-label" v-if="row.click_count > 0">clicks</span><span v-else style="color: #94a3b8;">—</span></div></template></el-table-column>
                    <el-table-column label="Open Rate" width="120" align="center"><template #default="{ row }"><div v-if="row.sent_count > 0"><span style="font-weight: 600; color: #0ea5e9;">{{ calculateOpenRate(row) }}%</span><el-progress :percentage="parseInt(calculateOpenRate(row))" style="margin-top: 4px;"></el-progress></div><span v-else style="color: #94a3b8;">—</span></template></el-table-column>
                    <el-table-column label="From" width="160" show-overflow-tooltip><template #default="{ row }"><div style="font-size: 12px;"><div>{{ row.from_name }}</div><div style="color: #94a3b8;">{{ row.from_email }}</div></div></template></el-table-column>
                    <el-table-column prop="created_at" label="Created" width="160" sortable align="center"><template #default="{ row }"><div class="ccsp-date-cell"><div class="date-text">{{ formatDate(row.created_at) }}</div><div class="date-ago">{{ getTimeAgo(row.created_at) }}</div></div></template></el-table-column>
                    <el-table-column v-if="hasScheduledOrSent" prop="sent_at" label="Sent/Scheduled" width="160" align="center"><template #default="{ row }"><div v-if="row.sent_at || row.scheduled_at" class="ccsp-date-cell"><div class="date-text">{{ formatDate(row.sent_at || row.scheduled_at) }}</div><div class="date-ago">{{ getTimeAgo(row.sent_at || row.scheduled_at) }}</div></div><span v-else style="color: #94a3b8;">—</span></template></el-table-column>
                    <el-table-column label="Actions" width="240" fixed="right" align="center">
                        <template #default="{ row }">
                            <el-button-group>
                                <el-tooltip v-if="row.status === 'draft'" content="Edit Campaign" placement="top"><el-button type="primary" size="small" @click="handleEditCampaign(row)"><i class="fas fa-edit"></i></el-button></el-tooltip>
                                <el-tooltip content="Build/Customize" placement="top"><el-button type="warning" size="small" @click="handleBuildCampaign(row)"><i class="fas fa-cog"></i></el-button></el-tooltip>
                                
                                  <!-- old analytics -->
                              <!--  <el-tooltip content="View Analytics" placement="top"><el-button type="info" size="small" @click="handleViewAnalytics(row)"><i class="fas fa-chart-bar"></i></el-button></el-tooltip> -->
                                 
                              <!--   <el-tooltip content="View Report" placement="top">
                                    <el-button type="primary" size="small" @click="handleViewReport(row)" >
                                      <i class="fas fa-chart-pie"></i>
                                    </el-button>
                                </el-tooltip> -->
                                <!-- Abive one commented out coz it was showing int eh free version also below one to hide in teh free version-->
                                <el-tooltip
                                  v-if="canViewProReports"
                                  content="View Report"
                                  placement="top"
                                >
                                  <el-button type="primary" size="small" @click="handleViewReport(row)">
                                    <i class="fas fa-chart-pie"></i>
                                  </el-button>
                                </el-tooltip>

                                <el-tooltip content="Duplicate" placement="top"><el-button type="success" size="small" @click="handleDuplicateCampaign(row)" :loading="duplicatingId === row.id"><i class="fas fa-copy"></i></el-button></el-tooltip>
                                <el-tooltip content="Delete" placement="top"><el-button type="danger" size="small" @click="handleDeleteCampaign(row.id)" :loading="deletingId === row.id"><i class="fas fa-trash"></i></el-button></el-tooltip>
                            </el-button-group>
                        </template>
                    </el-table-column>
                </el-table>
                <div style="margin-top: 10px; padding: 10px; display: flex; justify-content: space-between; align-items: center;">
                    <div style="color: #64748b; font-size: 14px;">Showing {{ (pagination.currentPage - 1) * pagination.pageSize + 1 }} to {{ Math.min(pagination.currentPage * pagination.pageSize, filteredCampaigns.length) }} of {{ filteredCampaigns.length }} campaigns</div>
                    <el-pagination v-model:current-page="pagination.currentPage" v-model:page-size="pagination.pageSize" :page-sizes="[10, 20, 50, 100]" :total="filteredCampaigns.length" layout="sizes, prev, pager, next"></el-pagination>
                </div>
            </el-card>

            <CreateCampaignModal :visible="showCreateModal" :editing-campaign="editingCampaign" :available-lists="availableLists" :available-templates="availableTemplates" @save="handleCampaignSaved" @close="showCreateModal = false"></CreateCampaignModal>
            <CampaignBuilderDrawer :visible="showBuilderDrawer" :campaign-data="builderCampaignData" :available-lists="availableLists" :available-templates="availableTemplates" :available-tags="availableTags" :available-segments="availableSegments" @close="handleCloseBuilder" @saved="handleCampaignSaved"></CampaignBuilderDrawer>
            <CampaignAnalyticsDrawer v-model:visible="showAnalyticsDrawer" :campaign-id="selectedCampaignId" :available-lists="availableLists" :available-tags="availableTags" />
            
            
            <CampaignReportsDrawer
              v-if="canViewProReports"
              :visible="showReportDrawer"
              :campaign-id="selectedReportCampaign?.id"
              :campaign-name="selectedReportCampaign?.name || ''"
              :campaign="selectedReportCampaign"
              @close="handleCloseReportDrawer"
            />
        </div>
    `,

  components: {
    CreateCampaignModal,
    CampaignBuilderDrawer,
    CampaignAnalyticsDrawer,

    CampaignReportsDrawer,
  },

  setup() {
    const loading = ref(false);
    const bulkDeleteLoading = ref(false);
    const showCreateModal = ref(false);
    const showBuilderDrawer = ref(false);
    const builderCampaignData = ref(null);
    const searchQuery = ref("");
    const filterStatus = ref("");
    const filterType = ref("");
    const selectedCampaigns = ref([]);
    const duplicatingId = ref(null);
    const deletingId = ref(null);
    const campaigns = ref([]);
    const editingCampaign = ref(null);
    const availableLists = ref([]);
    const availableTemplates = ref([]);
    const availableTags = ref([]);
    const availableSegments = ref([]);
    const showAnalyticsDrawer = ref(false);
    const selectedCampaignId = ref(null);


    const canViewProReports = ccspNormHasProAccess();

    // new 
    const showReportDrawer = ref(false);
    const selectedReportCampaign = ref(null);

    const handleViewReport = (campaign) => {
        if (!canViewProReports) return;

      selectedReportCampaign.value = campaign;
      selectedCampaignId.value = campaign?.id ?? null;
      showReportDrawer.value = true;
    };

    const handleCloseReportDrawer = () => {
      showReportDrawer.value = false;
      selectedReportCampaign.value = null;
    };

    // new 


    const statsCards = ref([
      {
        title: "Total Campaigns",
        value: "0",
        icon: "fas fa-envelope",
        color: "#0ea5e9",
        bgColor: "#e0f2fe",
        description: "Normal campaigns",
      },
      {
        title: "Draft Mode",
        value: "0",
        icon: "fas fa-file-alt",
        color: "#10b981",
        bgColor: "#ecfdf5",
        description: "Not sent",
      },
      {
        title: "Completed",
        value: "0",
        icon: "fas fa-check-circle",
        color: "#f59e0b",
        bgColor: "#fefce8",
        description: "Campaigns",
      },
      {
        title: "Email Stats",
        value: "0 / 0 / 0",
        icon: "fas fa-chart-bar",
        color: "#8b5cf6",
        bgColor: "#f3e8ff",
        description: "Sent / Opens / Clicks",
      },
    ]);
    const pagination = reactive({ currentPage: 1, pageSize: 20 });

    const formatSubject = (subject, maxLength = 20) => {
      if (!subject) return [];
      try {
        const parsed =
          typeof subject === "string" ? JSON.parse(subject) : subject;
        if (!parsed?.subjects || !Array.isArray(parsed.subjects)) return [];
        const colors = ["#409EFF", "#67C23A", "#E6A23C", "#F56C6C", "#909399"];
        return parsed.subjects.map((s, index) => {
          let text = s?.text || "";
          const fullText = text;
          const percentage = s?.percentage ?? 0;
          if (text.length > maxLength) text = text.slice(0, maxLength) + "...";
          return {
            text,
            fullText,
            percentage,
            color: colors[index % colors.length],
            variantLabel: `A${index + 1}`,
          };
        });
      } catch (e) {
        console.warn("Invalid subject format:", e);
        return [];
      }
    };
    const extractSubjectText = (subject) => {
      if (!subject) return "";
      try {
        const parsed = JSON.parse(subject);
        if (Array.isArray(parsed)) return parsed.map((s) => s.text).join(" ");
      } catch (e) {}
      return subject;
    };

    const filteredCampaigns = computed(() => {
      let filtered = [...campaigns.value];
      if (searchQuery.value) {
        const query = searchQuery.value.toLowerCase();
        filtered = filtered.filter(
          (campaign) =>
            (campaign.name || "").toLowerCase().includes(query) ||
            extractSubjectText(campaign.subject)
              .toLowerCase()
              .includes(query) ||
            (campaign.from_email || "").toLowerCase().includes(query),
        );
      }
      if (filterStatus.value)
        filtered = filtered.filter(
          (campaign) => campaign.status === filterStatus.value,
        );
      if (filterType.value)
        filtered = filtered.filter(
          (campaign) => campaign.email_types === filterType.value,
        );
      return filtered;
    });
    const paginatedCampaigns = computed(() => {
      const start = (pagination.currentPage - 1) * pagination.pageSize;
      const end = start + pagination.pageSize;
      return filteredCampaigns.value.slice(start, end);
    });
    const hasScheduledOrSent = computed(() =>
      campaigns.value.some((c) => c.sent_at || c.scheduled_at),
    );

    const fetchCampaigns = async () => {
      loading.value = true;
      try {
        const response = await fetch(
          window.ajaxurl || "/wp-admin/admin-ajax.php",
          {
            method: "POST",
            body: new URLSearchParams({
              action: "ccspmailer_admin_action",
              admin_action: "get_campaigns_vue",
              nonce: ccspmailer_admin.nonce,
            }),
          },
        );

        const data = await response.json();
        if (data.success) {
          campaigns.value = Array.isArray(data.data.campaigns)
            ? data.data.campaigns
            : [];
          availableLists.value = Array.isArray(data.data.lists)
            ? data.data.lists
            : [];
          availableTemplates.value = Array.isArray(data.data.templates)
            ? data.data.templates
            : [];
          availableTags.value = Array.isArray(data.data.tags)
            ? data.data.tags
            : [];
          availableSegments.value = Array.isArray(data.data.segments)
            ? data.data.segments
            : [];
          pagination.currentPage = 1;

          // Calculate stats after loading campaigns
          calculateStats();
        } else {
          ElNotification({
            title: "Error",
            message: "Failed to load campaigns",
            type: "error",
            duration: 3000,
            position: "bottom-right",
          });
        }
      } catch (error) {
        console.error("Error fetching campaigns:", error);
        ElNotification({
          title: "Error",
          message: "Failed to load campaigns",
          type: "error",
          duration: 3000,
          position: "bottom-right",
        });
      } finally {
        loading.value = false;
      }
    };

    const handleSearch = () => {
      pagination.currentPage = 1;
    };
    const handleFilterChange = () => {
      pagination.currentPage = 1;
    };
    const handleSelectionChange = (selection) => {
      selectedCampaigns.value = selection;
    };
    const handleCreateCampaign = () => {
      editingCampaign.value = null;
      showCreateModal.value = true;
    };
    const handleEditCampaign = (campaign) => {
      editingCampaign.value = campaign;
      showCreateModal.value = true;
    };

    const handleBuildCampaign = (row) => {
      builderCampaignData.value = { id: row.id };
      showBuilderDrawer.value = true;
    };

    const handleCloseBuilder = () => {
      showBuilderDrawer.value = false;
    };

    const handleViewAnalytics = (campaign) => {
      console.log("Viewing analytics for campaign:", campaign);
      selectedCampaignId.value = campaign.id;
      showAnalyticsDrawer.value = true;
    };

    const handleDuplicateCampaign = async (campaign) => {
      duplicatingId.value = campaign.id;
      try {
        const formData = new URLSearchParams({
          action: "ccspmailer_admin_action",
          admin_action: "duplicate_campaign_vue",
          campaign_id: campaign.id,
          nonce: ccspmailer_admin.nonce,
        });

        const response = await fetch(
          window.ajaxurl || "/wp-admin/admin-ajax.php",
          { method: "POST", body: formData },
        );
        const data = await response.json();
        if (data.success) {
          ElNotification({
            title: "Success",
            message: "Campaign duplicated successfully!",
            type: "success",
            duration: 3000,
            position: "bottom-right",
          });
          await fetchCampaigns();
        } else {
          ElNotification({
            title: "Error",
            message: data.data || "Failed to duplicate campaign",
            type: "error",
            duration: 3000,
            position: "bottom-right",
          });
        }
      } catch (error) {
        console.error("Error:", error);
        ElNotification({
          title: "Error",
          message: "Failed to duplicate campaign",
          type: "error",
          duration: 3000,
          position: "bottom-right",
        });
      } finally {
        duplicatingId.value = null;
      }
    };

    const handleDeleteCampaign = async (campaignId) => {
      try {
        await ElMessageBox.confirm(
          "Are you sure you want to delete this campaign? This action cannot be undone.",
          "Delete Campaign",
          {
            confirmButtonText: "Delete",
            cancelButtonText: "Cancel",
            type: "warning",
          },
        );
        deletingId.value = campaignId;
        const response = await fetch(
          window.ajaxurl || "/wp-admin/admin-ajax.php",
          {
            method: "POST",
            body: new URLSearchParams({
              action: "ccspmailer_admin_action",
              admin_action: "delete_campaign_vue",
              campaign_id: campaignId,
              nonce: ccspmailer_admin.nonce,
            }),
          },
        );
        const data = await response.json();
        if (data.success) {
          ElNotification({
            title: "Success",
            message: "Campaign deleted successfully!",
            type: "success",
            duration: 3000,
            position: "bottom-right",
          });
          await fetchCampaigns();
        } else {
          ElNotification({
            title: "Error",
            message: data.data || "Failed to delete campaign",
            type: "error",
            duration: 3000,
            position: "bottom-right",
          });
        }
      } catch (error) {
        if (error !== "cancel") {
          console.error("Error:", error);
          ElNotification({
            title: "Error",
            message: "Failed to delete campaign",
            type: "error",
            duration: 3000,
            position: "bottom-right",
          });
        }
      } finally {
        deletingId.value = null;
      }
    };

    const handleBulkDelete = async () => {
      try {
        await ElMessageBox.confirm(
          `Delete ${selectedCampaigns.value.length} campaign(s)? This action cannot be undone.`,
          "Delete Campaigns",
          {
            confirmButtonText: "Delete",
            cancelButtonText: "Cancel",
            type: "warning",
          },
        );
        bulkDeleteLoading.value = true;
        let deletedCount = 0;
        for (const campaign of selectedCampaigns.value) {
          const response = await fetch(
            window.ajaxurl || "/wp-admin/admin-ajax.php",
            {
              method: "POST",
              body: new URLSearchParams({
                action: "ccspmailer_admin_action",
                admin_action: "delete_campaign_vue",
                campaign_id: campaign.id,
                nonce: ccspmailer_admin.nonce,
              }),
            },
          );
          const data = await response.json();
          if (data.success) deletedCount++;
        }
        ElNotification({
          title: "Success",
          message: `${deletedCount} campaign(s) deleted successfully!`,
          type: "success",
          duration: 5000,
          position: "bottom-right",
        });
        selectedCampaigns.value = [];
        await fetchCampaigns();
      } catch (error) {
        if (error !== "cancel") {
          console.error("Error:", error);
          ElNotification({
            title: "Error",
            message: "Failed to delete campaigns",
            type: "error",
            duration: 3000,
            position: "bottom-right",
          });
        }
      } finally {
        bulkDeleteLoading.value = false;
      }
    };

    const handleExportCampaigns = () => {
      const campaignIds = filteredCampaigns.value.map((c) => c.id).join(",");
      window.location.href = `${window.ajaxurl}?action=ccspmailer_admin_action&admin_action=export_campaigns_vue&campaign_ids=${campaignIds}&nonce=${ccspmailer_admin.nonce}`;
      ElNotification({
        title: "Success",
        message: "Download starting...",
        type: "success",
        duration: 3000,
      });
    };

    const handleBulkExport = () => {
      const campaignIds = selectedCampaigns.value.map((c) => c.id).join(",");
      window.location.href = `${window.ajaxurl}?action=ccspmailer_admin_action&admin_action=export_campaigns_vue&campaign_ids=${campaignIds}&nonce=${ccspmailer_admin.nonce}`;
      ElNotification({
        title: "Success",
        message: "Download starting...",
        type: "success",
        duration: 3000,
      });
    };

    const handleCampaignSaved = () => {
      showBuilderDrawer.value = false;
      fetchCampaigns();
    };

    const getStatusType = (status) => {
      const map = {
        draft: "info",
        scheduled: "warning",
        running: "success",
        sending: "success",
        completed: "success",
        sent: "success",
        paused: "warning",
        cancelled: "danger",
        queued: "info",
        processing: "warning",
        failed: "danger",
        archived: "info",
      };
      return map[status] || "info";
    };
    const getStatusIcon = (status) => {
      const map = {
        draft: "fas fa-file-alt",
        queued: "fas fa-clock",
        scheduled: "fas fa-calendar-alt",
        running: "fas fa-play",
        sending: "fas fa-paper-plane",
        sent: "fas fa-check",
        completed: "fas fa-check-circle",
        paused: "fas fa-pause",
        cancelled: "fas fa-times",
        processing: "fas fa-cog",
        failed: "fas fa-exclamation-triangle",
        archived: "fas fa-archive",
      };
      return map[status] || "fas fa-question";
    };
    const getCampaignColor = (status) => {
      const map = {
        draft: "#3b82f6",
        queued: "#9181f0",
        scheduled: "#f59e0b",
        running: "#10b981",
        processing: "#f59e0b",
        sending: "#10b981",
        sent: "#10b981",
        completed: "#10b981",
        paused: "#f59e0b",
        cancelled: "#ef4444",
      };
      return map[status] || "#6b7280";
    };
    const formatStatus = (status) => {
      const map = {
        draft: "Draft",
        scheduled: "Scheduled",
        running: "Running",
        sending: "Sending",
        sent: "Sent",
        completed: "Completed",
        paused: "Paused",
        cancelled: "Cancelled",
        queued: "Queued",
        processing: "Processing",
        failed: "Failed",
        archived: "Archived",
      };
      return map[status] || status;
    };
    const formatType = (type) => {
      const map = {
        newsletter: "Newsletter",
        promotional: "Promotional",
        transactional: "Transactional",
        drip: "Drip",
        automation: "Automation",
      };
      return map[type] || type;
    };
    const getTypeIcon = (type) => {
      const map = {
        newsletter: "fas fa-newspaper",
        promotional: "fas fa-tag",
        transactional: "fas fa-receipt",
        drip: "fas fa-water",
        automation: "fas fa-robot",
      };
      return map[type] || "fas fa-envelope";
    };

    const formatDate = (dateString) => {
      if (!dateString) return "N/A";
      const date = new Date(dateString);
      return date.toLocaleDateString("en-US", {
        year: "numeric",
        month: "short",
        day: "numeric",
      });
    };
    const getTimeAgo = (dateString) => {
      if (!dateString) return "";
      const date = new Date(dateString);
      const seconds = Math.floor((new Date() - date) / 1000);
      if (seconds < 60) return "Just now";
      const minutes = Math.floor(seconds / 60);
      if (minutes < 60) return `${minutes}m ago`;
      const hours = Math.floor(minutes / 60);
      if (hours < 24) return `${hours}h ago`;
      const days = Math.floor(hours / 24);
      return `${days}d ago`;
    };
    const formatNumber = (num) => {
      if (!num) return "0";
      return parseInt(num).toLocaleString();
    };
    const calculateOpenRate = (campaign) => {
      const sent = parseInt(campaign.sent_count || 0);
      const opened = parseInt(campaign.open_count || 0);
      if (sent === 0) return "0";
      return Math.round((opened / sent) * 100);
    };

    const calculateStats = () => {
      if (campaigns.value.length === 0) {
        statsCards.value[0].value = "0";
        statsCards.value[1].value = "0";
        statsCards.value[2].value = "0";
        statsCards.value[3].value = "0 / 0 / 0";
        return;
      }
      const totalCampaigns = campaigns.value.length;
      statsCards.value[0].value = totalCampaigns.toString();
      const draftCount = campaigns.value.filter(
        (c) => c.status === "draft",
      ).length;
      statsCards.value[1].value = draftCount.toString();
      const completedCount = campaigns.value.filter(
        (c) => c.status === "completed" || c.campaign_status === "sent",
      ).length;
      statsCards.value[2].value = completedCount.toString();
      const totalSent = campaigns.value.reduce(
        (sum, c) => sum + parseInt(c.sent_count || 0),
        0,
      );
      const totalOpens = campaigns.value.reduce(
        (sum, c) => sum + parseInt(c.open_count || 0),
        0,
      );
      const totalClicks = campaigns.value.reduce(
        (sum, c) => sum + parseInt(c.click_count || 0),
        0,
      );
      statsCards.value[3].value = `${formatNumber(totalSent)} / ${formatNumber(totalOpens)} / ${formatNumber(totalClicks)}`;
    };

    const refreshCampaigns = () => {
      fetchCampaigns();
    };

    onMounted(() => {
      fetchCampaigns();
    });

    return {
      loading,
      bulkDeleteLoading,
      showCreateModal,
      searchQuery,
      filterStatus,
      filterType,
      selectedCampaigns,
      duplicatingId,
      deletingId,
      editingCampaign,
      campaigns,
      availableLists,
      availableTemplates,
      availableTags,
      availableSegments,
      formatSubject,
      extractSubjectText,
      filteredCampaigns,
      paginatedCampaigns,
      pagination,
      hasScheduledOrSent,
      handleSearch,
      handleFilterChange,
      handleSelectionChange,
      handleCreateCampaign,
      handleEditCampaign,
      handleBuildCampaign,
      showBuilderDrawer,
      builderCampaignData,
      handleCloseBuilder,
      handleViewAnalytics,
      handleDuplicateCampaign,
      handleDeleteCampaign,
      handleBulkDelete,
      handleBulkExport,
      handleExportCampaigns,
      handleCampaignSaved,
      getStatusType,
      getStatusIcon,
      getCampaignColor,
      formatStatus,
      formatType,
      getTypeIcon,
      formatDate,
      getTimeAgo,
      formatNumber,
      calculateOpenRate,
      showAnalyticsDrawer,
      selectedCampaignId,
      statsCards,
      calculateStats,
      refreshCampaigns,

      // new added on 07 sugust 2026
      showReportDrawer,
      selectedReportCampaign,
      canViewProReports,
      handleViewReport,
      handleCloseReportDrawer,
    };
  },
};

// ==========================================
// APP INITIALIZATION (ESM Style)
// ==========================================

// ✅ Export for external use if needed
export { CampaignsManager, CampaignBuilderDrawer, CreateCampaignModal, CampaignAnalyticsDrawer };
export default CampaignsManager;

// export default app;

const app = createApp({
  template: "<CampaignsManager />",
  components: { CampaignsManager , },
});

app.use(ElementPlus, {
  zIndex: 99999,
});

// Register child components globally on the app instance
// (This ensures they are available everywhere, matching previous window.X behavior)
app.component("EmailEditorPane", EmailEditorPane);
app.component("EmailRecipientPane", EmailRecipientPane);
app.component("EmailSubjectPane", EmailSubjectPane);

const container = document.getElementById(
  "ccspmailer-campaign-normal-vue-container",
);
if (container) {
  console.log("✅ Container found, mounting Vue app...");
  app.mount(container);
  console.log("✅ Vue app mounted successfully!");
} else {
  console.log("❌ CRITICAL: campaigns Vue container not found!");
}


