# NoSurat v4.0 - User Interface Design & Heroizi Template Integration

## UI/UX Design Philosophy

NoSurat v4.0 mengadopsi **modern, intuitive, dan accessibility-first design** menggunakan Heroizi admin template dengan Vue.js 3 dan Bootstrap 5, dirancang untuk mendukung **multi-organization workflow** dengan **self-service capabilities** yang kuat.

## Design Principles

### 1. User-Centered Design
- **Minimal Learning Curve**: Familiar interface patterns
- **Context-Aware Navigation**: Organization-specific menus
- **Progressive Disclosure**: Show relevant information at the right time
- **Error Prevention**: Clear validation and guidance

### 2. Organizational Hierarchy Visualization
- **Clear Authority Indicators**: Visual hierarchy levels
- **Approval Workflow Visualization**: Interactive workflow diagrams
- **Department-Based Theming**: Subtle organization identification

### 3. Self-Service Administration
- **Guided Workflows**: Step-by-step administrative tasks
- **Real-time Validation**: Immediate feedback on actions
- **Bulk Operations**: Efficient mass data management
- **Dashboard Analytics**: Actionable insights without IT dependency

## Heroizi Template Customization

### Template Architecture Integration

```typescript
// Vue.js 3 + Heroizi Template Structure
src/
├── components/
│   ├── common/
│   │   ├── BaseTable.vue
│   │   ├── BaseModal.vue
│   │   ├── BaseBreadcrumb.vue
│   │   └── BaseAlert.vue
│   ├── letter/
│   │   ├── LetterList.vue
│   │   ├── LetterForm.vue
│   │   ├── LetterApproval.vue
│   │   └── LetterWorkflow.vue
│   ├── admin/
│   │   ├── UserManagement.vue
│   │   ├── DepartmentManager.vue
│   │   ├── HierarchyVisualizer.vue
│   │   └── BulkImportWizard.vue
│   └── dashboard/
│       ├── OrganizationDashboard.vue
│       ├── LetterStatistics.vue
│       └── WorkflowMetrics.vue
├── layouts/
│   ├── DefaultLayout.vue
│   ├── AuthLayout.vue
│   └── AdminLayout.vue
├── views/
│   ├── Dashboard.vue
│   ├── Letters/
│   ├── Administration/
│   └── Profile/
├── stores/
│   ├── authStore.js
│   ├── organizationStore.js
│   ├── letterStore.js
│   └── uiStore.js
└── composables/
    ├── usePermissions.js
    ├── useHierarchy.js
    └── useWorkflow.js
```

### Customized Heroizi Components

```vue
<!-- OrganizationAwareLayout.vue -->
<template>
  <div class="layout-wrapper">
    <!-- Top Navigation with Organization Context -->
    <nav class="navbar navbar-expand-lg bg-primary shadow-sm">
      <div class="container-fluid px-4">
        <!-- Organization Branding -->
        <div class="navbar-brand d-flex align-items-center">
          <img 
            :src="currentOrganization.logo" 
            :alt="currentOrganization.name"
            class="logo me-2"
            height="32"
          />
          <span class="fw-bold text-white">{{ currentOrganization.name }}</span>
        </div>

        <!-- User Menu with Hierarchy Indicator -->
        <div class="navbar-nav ms-auto">
          <div class="nav-item dropdown">
            <a 
              class="nav-link dropdown-toggle text-white d-flex align-items-center" 
              href="#" 
              data-bs-toggle="dropdown"
            >
              <div class="user-avatar me-2">
                <img :src="user.avatar" class="rounded-circle" width="32" height="32" />
                <span class="position-indicator" :class="hierarchyLevelClass">
                  {{ user.position.hierarchy_level }}
                </span>
              </div>
              <div class="text-start">
                <div class="fw-semibold">{{ user.full_name }}</div>
                <small class="text-light opacity-75">{{ user.position.name }}</small>
              </div>
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
              <li><router-link class="dropdown-item" to="/profile">Profile</router-link></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item" @click="logout">Logout</a></li>
            </ul>
          </div>
        </div>
      </div>
    </nav>

    <!-- Sidebar Navigation -->
    <div class="layout-container">
      <aside class="layout-sidebar bg-white shadow-sm">
        <div class="sidebar-header p-3 border-bottom">
          <h5 class="mb-0 text-muted">{{ $t('navigation.main_menu') }}</h5>
        </div>
        
        <nav class="sidebar-nav">
          <div class="nav-section">
            <div class="nav-section-title">{{ $t('navigation.core_functions') }}</div>
            <ul class="nav flex-column">
              <li class="nav-item">
                <router-link class="nav-link" to="/dashboard">
                  <i class="ri-dashboard-line me-2"></i>
                  {{ $t('navigation.dashboard') }}
                </router-link>
              </li>
              <li class="nav-item">
                <router-link class="nav-link" to="/letters">
                  <i class="ri-file-text-line me-2"></i>
                  {{ $t('navigation.letters') }}
                  <span v-if="pendingLettersCount" class="badge bg-warning">
                    {{ pendingLettersCount }}
                  </span>
                </router-link>
              </li>
            </ul>
          </div>

          <!-- Admin Functions (Hierarchy-based visibility) -->
          <div class="nav-section" v-if="canAccessAdmin">
            <div class="nav-section-title">{{ $t('navigation.administration') }}</div>
            <ul class="nav flex-column">
              <li class="nav-item">
                <router-link class="nav-link" to="/admin/users">
                  <i class="ri-user-settings-line me-2"></i>
                  {{ $t('navigation.user_management') }}
                </router-link>
              </li>
              <li class="nav-item">
                <router-link class="nav-link" to="/admin/hierarchy">
                  <i class="ri-organization-chart me-2"></i>
                  {{ $t('navigation.organization_hierarchy') }}
                </router-link>
              </li>
            </ul>
          </div>
        </nav>
      </aside>

      <!-- Main Content Area -->
      <main class="layout-content">
        <router-view />
      </main>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { useAuthStore } from '@/stores/authStore'
import { useOrganizationStore } from '@/stores/organizationStore'

const authStore = useAuthStore()
const organizationStore = useOrganizationStore()

const user = computed(() => authStore.user)
const currentOrganization = computed(() => organizationStore.current)
const pendingLettersCount = computed(() => authStore.pendingApprovals)

const hierarchyLevelClass = computed(() => {
  const level = user.value.position.hierarchy_level
  if (level <= 2) return 'hierarchy-executive'
  if (level <= 4) return 'hierarchy-senior'
  if (level <= 6) return 'hierarchy-manager'
  return 'hierarchy-staff'
})

const canAccessAdmin = computed(() => {
  return user.value.is_admin || user.value.position.hierarchy_level <= 5
})
</script>
```

## Dashboard Design

### Multi-Organization Dashboard

```vue
<!-- OrganizationDashboard.vue -->
<template>
  <div class="dashboard-container">
    <!-- Dashboard Header -->
    <div class="dashboard-header mb-4">
      <div class="row align-items-center">
        <div class="col">
          <h1 class="h3 mb-1">{{ $t('dashboard.welcome_back') }}, {{ user.first_name }}!</h1>
          <p class="text-muted">{{ currentOrganization.name }} - {{ user.department.name }}</p>
        </div>
        <div class="col-auto">
          <div class="quick-actions d-flex gap-2">
            <button 
              class="btn btn-primary"
              @click="createNewLetter"
            >
              <i class="ri-add-line me-1"></i>
              {{ $t('dashboard.new_letter') }}
            </button>
            <button 
              class="btn btn-outline-secondary"
              @click="openBulkImport"
              v-if="canBulkImport"
            >
              <i class="ri-upload-line me-1"></i>
              {{ $t('dashboard.bulk_import') }}
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Key Metrics Cards -->
    <div class="row mb-4">
      <div class="col-xl-3 col-md-6 mb-3">
        <div class="card border-0 shadow-sm">
          <div class="card-body">
            <div class="d-flex align-items-center">
              <div class="flex-shrink-0">
                <div class="metric-icon bg-primary-subtle text-primary">
                  <i class="ri-file-text-line"></i>
                </div>
              </div>
              <div class="flex-grow-1 ms-3">
                <p class="mb-1 text-muted">{{ $t('dashboard.total_letters') }}</p>
                <h4 class="mb-0">{{ formatNumber(metrics.totalLetters) }}</h4>
                <small class="text-success">
                  <i class="ri-arrow-up-line"></i>
                  +{{ metrics.lettersGrowth }}% {{ $t('dashboard.this_month') }}
                </small>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-xl-3 col-md-6 mb-3">
        <div class="card border-0 shadow-sm">
          <div class="card-body">
            <div class="d-flex align-items-center">
              <div class="flex-shrink-0">
                <div class="metric-icon bg-warning-subtle text-warning">
                  <i class="ri-time-line"></i>
                </div>
              </div>
              <div class="flex-grow-1 ms-3">
                <p class="mb-1 text-muted">{{ $t('dashboard.pending_approvals') }}</p>
                <h4 class="mb-0">{{ metrics.pendingApprovals }}</h4>
                <router-link 
                  to="/letters?status=pending_approval" 
                  class="text-decoration-none small"
                >
                  {{ $t('dashboard.view_all') }} →
                </router-link>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-xl-3 col-md-6 mb-3">
        <div class="card border-0 shadow-sm">
          <div class="card-body">
            <div class="d-flex align-items-center">
              <div class="flex-shrink-0">
                <div class="metric-icon bg-success-subtle text-success">
                  <i class="ri-check-double-line"></i>
                </div>
              </div>
              <div class="flex-grow-1 ms-3">
                <p class="mb-1 text-muted">{{ $t('dashboard.approved_today') }}</p>
                <h4 class="mb-0">{{ metrics.approvedToday }}</h4>
                <small class="text-muted">
                  {{ metrics.approvalRate }}% {{ $t('dashboard.approval_rate') }}
                </small>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-xl-3 col-md-6 mb-3">
        <div class="card border-0 shadow-sm">
          <div class="card-body">
            <div class="d-flex align-items-center">
              <div class="flex-shrink-0">
                <div class="metric-icon bg-info-subtle text-info">
                  <i class="ri-team-line"></i>
                </div>
              </div>
              <div class="flex-grow-1 ms-3">
                <p class="mb-1 text-muted">{{ $t('dashboard.active_users') }}</p>
                <h4 class="mb-0">{{ metrics.activeUsers }}</h4>
                <small class="text-muted">
                  {{ metrics.departmentUsers }} {{ $t('dashboard.in_department') }}
                </small>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Main Dashboard Content -->
    <div class="row">
      <!-- Letter Statistics Chart -->
      <div class="col-xl-8 mb-4">
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-transparent border-0 pb-0">
            <div class="d-flex align-items-center justify-content-between">
              <h5 class="card-title mb-0">{{ $t('dashboard.letter_trends') }}</h5>
              <div class="btn-group btn-group-sm">
                <button 
                  class="btn btn-outline-secondary"
                  :class="{ active: chartPeriod === '7d' }"
                  @click="chartPeriod = '7d'"
                >
                  7d
                </button>
                <button 
                  class="btn btn-outline-secondary"
                  :class="{ active: chartPeriod === '30d' }"
                  @click="chartPeriod = '30d'"
                >
                  30d
                </button>
                <button 
                  class="btn btn-outline-secondary"
                  :class="{ active: chartPeriod === '90d' }"
                  @click="chartPeriod = '90d'"
                >
                  90d
                </button>
              </div>
            </div>
          </div>
          <div class="card-body">
            <LetterTrendsChart :period="chartPeriod" :data="chartData" />
          </div>
        </div>
      </div>

      <!-- Workflow Status -->
      <div class="col-xl-4 mb-4">
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-transparent border-0 pb-0">
            <h5 class="card-title mb-0">{{ $t('dashboard.workflow_status') }}</h5>
          </div>
          <div class="card-body">
            <WorkflowStatusChart :data="workflowData" />
          </div>
        </div>
      </div>
    </div>

    <!-- Recent Activities and Quick Actions -->
    <div class="row">
      <!-- Recent Letters -->
      <div class="col-lg-6 mb-4">
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-transparent border-0 pb-0">
            <div class="d-flex align-items-center justify-content-between">
              <h5 class="card-title mb-0">{{ $t('dashboard.recent_letters') }}</h5>
              <router-link to="/letters" class="btn btn-sm btn-outline-primary">
                {{ $t('dashboard.view_all') }}
              </router-link>
            </div>
          </div>
          <div class="card-body p-0">
            <div class="table-responsive">
              <table class="table table-hover mb-0">
                <tbody>
                  <tr v-for="letter in recentLetters" :key="letter.id">
                    <td class="border-0">
                      <div class="d-flex align-items-center">
                        <div class="letter-type-badge me-3">
                          <span class="badge" :class="getLetterTypeBadgeClass(letter.type)">
                            {{ letter.type }}
                          </span>
                        </div>
                        <div class="flex-grow-1">
                          <h6 class="mb-1">
                            <router-link 
                              :to="`/letters/${letter.id}`" 
                              class="text-decoration-none"
                            >
                              {{ letter.subject }}
                            </router-link>
                          </h6>
                          <small class="text-muted">
                            {{ letter.number }} • {{ formatDate(letter.created_at) }}
                          </small>
                        </div>
                        <div class="flex-shrink-0">
                          <span class="badge" :class="getStatusBadgeClass(letter.status)">
                            {{ $t(`letter.status.${letter.status}`) }}
                          </span>
                        </div>
                      </div>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <!-- Pending Approvals -->
      <div class="col-lg-6 mb-4">
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-transparent border-0 pb-0">
            <div class="d-flex align-items-center justify-content-between">
              <h5 class="card-title mb-0">{{ $t('dashboard.pending_approvals') }}</h5>
              <router-link 
                to="/letters?status=pending_approval&approver=me" 
                class="btn btn-sm btn-outline-warning"
              >
                {{ $t('dashboard.approve_all') }}
              </router-link>
            </div>
          </div>
          <div class="card-body p-0">
            <div class="approval-list">
              <div 
                v-for="approval in pendingApprovals" 
                :key="approval.id"
                class="approval-item p-3 border-bottom"
              >
                <div class="d-flex align-items-center justify-content-between">
                  <div class="flex-grow-1">
                    <h6 class="mb-1">{{ approval.letter.subject }}</h6>
                    <small class="text-muted">
                      {{ approval.letter.creator.full_name }} • 
                      {{ formatRelativeDate(approval.created_at) }}
                    </small>
                    <div class="mt-2">
                      <span class="badge bg-light text-dark">
                        {{ approval.letter.department.name }}
                      </span>
                      <span 
                        class="badge ms-1"
                        :class="getPriorityBadgeClass(approval.letter.priority)"
                      >
                        {{ $t(`letter.priority.${approval.letter.priority}`) }}
                      </span>
                    </div>
                  </div>
                  <div class="flex-shrink-0 ms-3">
                    <div class="btn-group btn-group-sm">
                      <button 
                        class="btn btn-outline-success"
                        @click="quickApprove(approval)"
                      >
                        <i class="ri-check-line"></i>
                      </button>
                      <button 
                        class="btn btn-outline-primary"
                        @click="viewApproval(approval)"
                      >
                        <i class="ri-eye-line"></i>
                      </button>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useAuthStore } from '@/stores/authStore'
import { useOrganizationStore } from '@/stores/organizationStore'
import { useDashboardData } from '@/composables/useDashboardData'

// Component imports
import LetterTrendsChart from '@/components/charts/LetterTrendsChart.vue'
import WorkflowStatusChart from '@/components/charts/WorkflowStatusChart.vue'

const authStore = useAuthStore()
const organizationStore = useOrganizationStore()
const { metrics, recentLetters, pendingApprovals, chartData, workflowData } = useDashboardData()

const user = computed(() => authStore.user)
const currentOrganization = computed(() => organizationStore.current)
const chartPeriod = ref('30d')

const canBulkImport = computed(() => {
  return user.value.is_admin || user.value.position.hierarchy_level <= 6
})
</script>
```

## Letter Management Interface

### Advanced Letter Creation Form

```vue
<!-- LetterCreationWizard.vue -->
<template>
  <div class="letter-wizard-container">
    <!-- Wizard Progress -->
    <div class="wizard-progress mb-4">
      <div class="progress" style="height: 4px;">
        <div 
          class="progress-bar bg-primary"
          :style="{ width: `${(currentStep / totalSteps) * 100}%` }"
        ></div>
      </div>
      <div class="wizard-steps mt-3">
        <div 
          v-for="(step, index) in steps" 
          :key="step.id"
          class="wizard-step"
          :class="{
            active: currentStep === index + 1,
            completed: currentStep > index + 1,
            disabled: currentStep < index + 1
          }"
        >
          <div class="step-indicator">
            <i v-if="currentStep > index + 1" class="ri-check-line"></i>
            <span v-else>{{ index + 1 }}</span>
          </div>
          <span class="step-label">{{ step.label }}</span>
        </div>
      </div>
    </div>

    <!-- Wizard Content -->
    <div class="wizard-content">
      <form @submit.prevent="handleSubmit">
        <!-- Step 1: Letter Type & Basic Info -->
        <div v-if="currentStep === 1" class="wizard-step-content">
          <div class="row">
            <div class="col-lg-8 mx-auto">
              <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent">
                  <h5 class="mb-0">{{ $t('letter.wizard.basic_information') }}</h5>
                </div>
                <div class="card-body">
                  <!-- Letter Type Selection -->
                  <div class="mb-4">
                    <label class="form-label fw-semibold">
                      {{ $t('letter.type') }} <span class="text-danger">*</span>
                    </label>
                    <div class="letter-type-grid">
                      <div 
                        v-for="type in letterTypes" 
                        :key="type.value"
                        class="letter-type-card"
                        :class="{ active: form.type === type.value }"
                        @click="form.type = type.value"
                      >
                        <div class="type-icon">
                          <i :class="type.icon"></i>
                        </div>
                        <div class="type-info">
                          <div class="type-name">{{ type.name }}</div>
                          <div class="type-description">{{ type.description }}</div>
                        </div>
                      </div>
                    </div>
                  </div>

                  <!-- Subject -->
                  <div class="mb-4">
                    <label class="form-label fw-semibold">
                      {{ $t('letter.subject') }} <span class="text-danger">*</span>
                    </label>
                    <input 
                      v-model="form.subject"
                      type="text" 
                      class="form-control form-control-lg"
                      :placeholder="$t('letter.subject_placeholder')"
                      :class="{ 'is-invalid': errors.subject }"
                    />
                    <div v-if="errors.subject" class="invalid-feedback">
                      {{ errors.subject }}
                    </div>
                  </div>

                  <!-- Priority & Classification -->
                  <div class="row">
                    <div class="col-md-6">
                      <label class="form-label fw-semibold">{{ $t('letter.priority') }}</label>
                      <select v-model="form.priority" class="form-select">
                        <option value="normal">{{ $t('letter.priority.normal') }}</option>
                        <option value="high">{{ $t('letter.priority.high') }}</option>
                        <option value="urgent">{{ $t('letter.priority.urgent') }}</option>
                      </select>
                    </div>
                    <div class="col-md-6">
                      <label class="form-label fw-semibold">{{ $t('letter.classification') }}</label>
                      <select v-model="form.classification" class="form-select">
                        <option value="internal">{{ $t('letter.classification.internal') }}</option>
                        <option value="public">{{ $t('letter.classification.public') }}</option>
                        <option value="confidential">{{ $t('letter.classification.confidential') }}</option>
                      </select>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Step 2: Recipients & Approval Chain -->
        <div v-if="currentStep === 2" class="wizard-step-content">
          <div class="row">
            <div class="col-lg-8 mx-auto">
              <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent">
                  <h5 class="mb-0">{{ $t('letter.wizard.recipients_approval') }}</h5>
                </div>
                <div class="card-body">
                  <!-- From (Based on Hierarchy) -->
                  <div class="mb-4">
                    <label class="form-label fw-semibold">
                      {{ $t('letter.from') }} <span class="text-danger">*</span>
                    </label>
                    <HierarchyUserSelector 
                      v-model="form.from_user_id"
                      :current-user="user"
                      :organization-id="user.organization_id"
                      class="form-control"
                    />
                  </div>

                  <!-- To Recipients -->
                  <div class="mb-4">
                    <label class="form-label fw-semibold">
                      {{ $t('letter.to') }} <span class="text-danger">*</span>
                    </label>
                    <RecipientSelector 
                      v-model="form.recipients"
                      :organization-id="user.organization_id"
                      multiple
                    />
                  </div>

                  <!-- Approval Workflow Preview -->
                  <div class="mb-4" v-if="approvalWorkflow.length > 0">
                    <label class="form-label fw-semibold">
                      {{ $t('letter.approval_workflow') }}
                    </label>
                    <div class="approval-workflow-preview">
                      <div 
                        v-for="(step, index) in approvalWorkflow" 
                        :key="index"
                        class="approval-step"
                      >
                        <div class="step-connector" v-if="index > 0"></div>
                        <div class="step-avatar">
                          <img 
                            :src="step.approver.avatar" 
                            :alt="step.approver.name"
                            class="rounded-circle"
                          />
                          <div class="step-number">{{ index + 1 }}</div>
                        </div>
                        <div class="step-info">
                          <div class="approver-name">{{ step.approver.name }}</div>
                          <div class="approver-position">{{ step.approver.position }}</div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Step 3: Content & Attachments -->
        <div v-if="currentStep === 3" class="wizard-step-content">
          <div class="row">
            <div class="col-12">
              <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent">
                  <h5 class="mb-0">{{ $t('letter.wizard.content_attachments') }}</h5>
                </div>
                <div class="card-body">
                  <!-- Rich Text Editor -->
                  <div class="mb-4">
                    <label class="form-label fw-semibold">
                      {{ $t('letter.content') }} <span class="text-danger">*</span>
                    </label>
                    <RichTextEditor 
                      v-model="form.content"
                      :placeholder="$t('letter.content_placeholder')"
                      :error="errors.content"
                    />
                  </div>

                  <!-- File Attachments -->
                  <div class="mb-4">
                    <label class="form-label fw-semibold">{{ $t('letter.attachments') }}</label>
                    <FileUploader 
                      v-model="form.attachments"
                      :max-files="5"
                      :max-size="10485760"
                      accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"
                    />
                  </div>

                  <!-- Letter Template Selection -->
                  <div class="mb-4" v-if="availableTemplates.length > 0">
                    <label class="form-label fw-semibold">{{ $t('letter.use_template') }}</label>
                    <TemplateSelector 
                      v-model="selectedTemplate"
                      :templates="availableTemplates"
                      @template-selected="applyTemplate"
                    />
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Step 4: Review & Submit -->
        <div v-if="currentStep === 4" class="wizard-step-content">
          <div class="row">
            <div class="col-lg-8 mx-auto">
              <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent">
                  <h5 class="mb-0">{{ $t('letter.wizard.review_submit') }}</h5>
                </div>
                <div class="card-body">
                  <LetterPreview :letter-data="form" />
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Wizard Navigation -->
        <div class="wizard-navigation mt-4">
          <div class="d-flex justify-content-between">
            <button 
              type="button"
              class="btn btn-outline-secondary"
              @click="previousStep"
              :disabled="currentStep === 1"
            >
              <i class="ri-arrow-left-line me-1"></i>
              {{ $t('common.previous') }}
            </button>
            
            <div class="d-flex gap-2">
              <button 
                type="button"
                class="btn btn-outline-primary"
                @click="saveDraft"
                v-if="currentStep === totalSteps"
              >
                {{ $t('letter.save_draft') }}
              </button>
              
              <button 
                v-if="currentStep < totalSteps"
                type="button"
                class="btn btn-primary"
                @click="nextStep"
                :disabled="!canProceedToNextStep"
              >
                {{ $t('common.next') }}
                <i class="ri-arrow-right-line ms-1"></i>
              </button>
              
              <button 
                v-else
                type="submit"
                class="btn btn-success"
                :disabled="isSubmitting"
              >
                <span v-if="isSubmitting" class="spinner-border spinner-border-sm me-1"></span>
                {{ $t('letter.submit_for_approval') }}
              </button>
            </div>
          </div>
        </div>
      </form>
    </div>
  </div>
</template>
```

## Administrative Interface

### Self-Service User Management

```vue
<!-- SelfServiceUserManagement.vue -->
<template>
  <div class="user-management-container">
    <!-- Page Header -->
    <div class="page-header mb-4">
      <div class="row align-items-center">
        <div class="col">
          <h1 class="h3 mb-1">{{ $t('admin.user_management') }}</h1>
          <p class="text-muted">
            {{ $t('admin.manage_users_description') }}
          </p>
        </div>
        <div class="col-auto">
          <div class="d-flex gap-2">
            <button 
              class="btn btn-outline-secondary"
              @click="openBulkImport"
            >
              <i class="ri-upload-line me-1"></i>
              {{ $t('admin.bulk_import') }}
            </button>
            <button 
              class="btn btn-primary"
              @click="openUserModal()"
            >
              <i class="ri-user-add-line me-1"></i>
              {{ $t('admin.add_user') }}
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Filters and Search -->
    <div class="filters-card mb-4">
      <div class="card border-0 shadow-sm">
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-4">
              <div class="input-group">
                <span class="input-group-text">
                  <i class="ri-search-line"></i>
                </span>
                <input 
                  v-model="filters.search"
                  type="text"
                  class="form-control"
                  :placeholder="$t('admin.search_users')"
                  @input="debouncedSearch"
                />
              </div>
            </div>
            <div class="col-md-2">
              <select v-model="filters.department" class="form-select">
                <option value="">{{ $t('admin.all_departments') }}</option>
                <option 
                  v-for="dept in departments" 
                  :key="dept.id" 
                  :value="dept.id"
                >
                  {{ dept.name }}
                </option>
              </select>
            </div>
            <div class="col-md-2">
              <select v-model="filters.position" class="form-select">
                <option value="">{{ $t('admin.all_positions') }}</option>
                <option 
                  v-for="pos in positions" 
                  :key="pos.id" 
                  :value="pos.id"
                >
                  {{ pos.name }}
                </option>
              </select>
            </div>
            <div class="col-md-2">
              <select v-model="filters.status" class="form-select">
                <option value="">{{ $t('admin.all_statuses') }}</option>
                <option value="active">{{ $t('admin.active') }}</option>
                <option value="inactive">{{ $t('admin.inactive') }}</option>
              </select>
            </div>
            <div class="col-md-2">
              <button 
                class="btn btn-outline-secondary w-100"
                @click="resetFilters"
              >
                {{ $t('admin.reset_filters') }}
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Users Table -->
    <div class="users-table-card">
      <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent border-0">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <h6 class="mb-0">{{ $t('admin.user_list') }}</h6>
              <small class="text-muted">{{ totalUsers }} {{ $t('admin.total_users') }}</small>
            </div>
            <div class="table-actions">
              <button 
                class="btn btn-sm btn-outline-secondary"
                @click="exportUsers"
              >
                <i class="ri-download-line me-1"></i>
                {{ $t('admin.export') }}
              </button>
            </div>
          </div>
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-hover mb-0">
              <thead class="table-light">
                <tr>
                  <th>
                    <div class="form-check">
                      <input 
                        v-model="selectAll"
                        class="form-check-input"
                        type="checkbox"
                        @change="toggleSelectAll"
                      />
                    </div>
                  </th>
                  <th>{{ $t('admin.user') }}</th>
                  <th>{{ $t('admin.position') }}</th>
                  <th>{{ $t('admin.department') }}</th>
                  <th>{{ $t('admin.status') }}</th>
                  <th>{{ $t('admin.last_login') }}</th>
                  <th class="text-center">{{ $t('admin.actions') }}</th>
                </tr>
              </thead>
              <tbody>
                <tr 
                  v-for="user in users" 
                  :key="user.id"
                  :class="{ 'table-active': selectedUsers.includes(user.id) }"
                >
                  <td>
                    <div class="form-check">
                      <input 
                        v-model="selectedUsers"
                        :value="user.id"
                        class="form-check-input"
                        type="checkbox"
                      />
                    </div>
                  </td>
                  <td>
                    <div class="d-flex align-items-center">
                      <div class="user-avatar me-3">
                        <img 
                          :src="user.avatar || '/default-avatar.png'"
                          :alt="user.full_name"
                          class="rounded-circle"
                          width="40"
                          height="40"
                        />
                        <div 
                          class="hierarchy-indicator"
                          :class="`hierarchy-level-${user.position?.hierarchy_level || 10}`"
                        >
                          {{ user.position?.hierarchy_level || '-' }}
                        </div>
                      </div>
                      <div>
                        <div class="fw-semibold">{{ user.full_name }}</div>
                        <div class="text-muted small">{{ user.username }}</div>
                        <div class="text-muted small">{{ user.email }}</div>
                      </div>
                    </div>
                  </td>
                  <td>
                    <span class="fw-medium">{{ user.position?.name || '-' }}</span>
                  </td>
                  <td>
                    <span class="badge bg-light text-dark">
                      {{ user.department?.name || '-' }}
                    </span>
                  </td>
                  <td>
                    <span 
                      class="badge"
                      :class="getUserStatusBadgeClass(user.employment_status)"
                    >
                      {{ $t(`admin.status.${user.employment_status}`) }}
                    </span>
                  </td>
                  <td>
                    <span v-if="user.last_login_at" class="text-muted small">
                      {{ formatRelativeDate(user.last_login_at) }}
                    </span>
                    <span v-else class="text-muted">{{ $t('admin.never_logged_in') }}</span>
                  </td>
                  <td class="text-center">
                    <div class="btn-group btn-group-sm">
                      <button 
                        class="btn btn-outline-primary"
                        @click="viewUser(user)"
                        :title="$t('admin.view_user')"
                      >
                        <i class="ri-eye-line"></i>
                      </button>
                      <button 
                        class="btn btn-outline-secondary"
                        @click="editUser(user)"
                        :title="$t('admin.edit_user')"
                        v-if="canEditUser(user)"
                      >
                        <i class="ri-edit-line"></i>
                      </button>
                      <div class="btn-group btn-group-sm">
                        <button 
                          class="btn btn-outline-secondary dropdown-toggle"
                          data-bs-toggle="dropdown"
                        >
                          <i class="ri-more-line"></i>
                        </button>
                        <ul class="dropdown-menu">
                          <li>
                            <a 
                              class="dropdown-item"
                              @click="resetPassword(user)"
                              v-if="canResetPassword(user)"
                            >
                              <i class="ri-key-line me-2"></i>
                              {{ $t('admin.reset_password') }}
                            </a>
                          </li>
                          <li>
                            <a 
                              class="dropdown-item"
                              @click="viewHistory(user)"
                            >
                              <i class="ri-history-line me-2"></i>
                              {{ $t('admin.view_history') }}
                            </a>
                          </li>
                          <li><hr class="dropdown-divider"></li>
                          <li>
                            <a 
                              class="dropdown-item text-danger"
                              @click="deactivateUser(user)"
                              v-if="user.is_active && canDeactivateUser(user)"
                            >
                              <i class="ri-user-forbid-line me-2"></i>
                              {{ $t('admin.deactivate') }}
                            </a>
                            <a 
                              class="dropdown-item text-success"
                              @click="activateUser(user)"
                              v-else-if="!user.is_active && canActivateUser(user)"
                            >
                              <i class="ri-user-line me-2"></i>
                              {{ $t('admin.activate') }}
                            </a>
                          </li>
                        </ul>
                      </div>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
        
        <!-- Pagination -->
        <div class="card-footer bg-transparent border-0">
          <div class="d-flex justify-content-between align-items-center">
            <div class="text-muted small">
              {{ $t('admin.showing_entries', { 
                start: (pagination.current_page - 1) * pagination.per_page + 1,
                end: Math.min(pagination.current_page * pagination.per_page, pagination.total),
                total: pagination.total 
              }) }}
            </div>
            <nav>
              <ul class="pagination pagination-sm mb-0">
                <li class="page-item" :class="{ disabled: !pagination.prev_page_url }">
                  <button class="page-link" @click="changePage(pagination.current_page - 1)">
                    <i class="ri-arrow-left-s-line"></i>
                  </button>
                </li>
                <li 
                  v-for="page in visiblePages" 
                  :key="page"
                  class="page-item"
                  :class="{ active: page === pagination.current_page }"
                >
                  <button class="page-link" @click="changePage(page)">
                    {{ page }}
                  </button>
                </li>
                <li class="page-item" :class="{ disabled: !pagination.next_page_url }">
                  <button class="page-link" @click="changePage(pagination.current_page + 1)">
                    <i class="ri-arrow-right-s-line"></i>
                  </button>
                </li>
              </ul>
            </nav>
          </div>
        </div>
      </div>
    </div>

    <!-- Bulk Actions Bar (when users are selected) -->
    <Transition name="slide-up">
      <div v-if="selectedUsers.length > 0" class="bulk-actions-bar">
        <div class="card border-0 shadow">
          <div class="card-body py-3">
            <div class="d-flex justify-content-between align-items-center">
              <div>
                <strong>{{ selectedUsers.length }}</strong> 
                {{ $t('admin.users_selected') }}
              </div>
              <div class="d-flex gap-2">
                <button class="btn btn-sm btn-outline-primary" @click="bulkExport">
                  <i class="ri-download-line me-1"></i>
                  {{ $t('admin.export_selected') }}
                </button>
                <button class="btn btn-sm btn-outline-warning" @click="bulkDeactivate">
                  <i class="ri-user-forbid-line me-1"></i>
                  {{ $t('admin.deactivate_selected') }}
                </button>
                <button class="btn btn-sm btn-outline-secondary" @click="clearSelection">
                  {{ $t('admin.clear_selection') }}
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </Transition>

    <!-- User Modal -->
    <UserModal 
      v-if="showUserModal"
      :user="editingUser"
      :departments="departments"
      :positions="positions"
      @close="showUserModal = false"
      @saved="onUserSaved"
    />

    <!-- Bulk Import Modal -->
    <BulkImportModal 
      v-if="showBulkImportModal"
      entity-type="users"
      @close="showBulkImportModal = false"
      @imported="onBulkImported"
    />
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useUserManagement } from '@/composables/useUserManagement'
import { usePermissions } from '@/composables/usePermissions'

// Component imports
import UserModal from '@/components/admin/UserModal.vue'
import BulkImportModal from '@/components/admin/BulkImportModal.vue'

const { 
  users, 
  departments, 
  positions, 
  filters, 
  pagination,
  selectedUsers,
  loadUsers,
  exportUsers,
  bulkDeactivate
} = useUserManagement()

const { canEditUser, canResetPassword, canDeactivateUser, canActivateUser } = usePermissions()

// UI state
const showUserModal = ref(false)
const showBulkImportModal = ref(false)
const editingUser = ref(null)

onMounted(() => {
  loadUsers()
})
</script>
```

## Responsive Design & Accessibility

### Mobile-First Approach

```scss
// Custom CSS for NoSurat v4.0
.nosurat-app {
  // Organization-based theming
  &.org-ytp {
    --primary-color: #1e40af;
    --secondary-color: #e11d48;
  }
  
  &.org-pba {
    --primary-color: #059669;
    --secondary-color: #dc2626;
  }

  // Hierarchy level indicators
  .hierarchy-level-1 { background: linear-gradient(45deg, #ffd700, #ffed4e); }
  .hierarchy-level-2 { background: linear-gradient(45deg, #c0c0c0, #e5e5e5); }
  .hierarchy-level-3 { background: linear-gradient(45deg, #cd7f32, #daa520); }
  .hierarchy-level-4 { background: linear-gradient(45deg, #6366f1, #8b5cf6); }
  .hierarchy-level-5 { background: linear-gradient(45deg, #06b6d4, #0891b2); }
}

// Responsive navigation
@media (max-width: 768px) {
  .layout-sidebar {
    position: fixed;
    top: 0;
    left: -300px;
    width: 300px;
    height: 100vh;
    z-index: 1050;
    transition: left 0.3s ease;
    
    &.open {
      left: 0;
    }
  }
  
  .layout-content {
    margin-left: 0 !important;
  }
}

// Accessibility improvements
.skip-link {
  position: absolute;
  top: -40px;
  left: 6px;
  background: var(--bs-primary);
  color: white;
  padding: 8px;
  text-decoration: none;
  z-index: 9999;
  
  &:focus {
    top: 6px;
  }
}

// High contrast mode support
@media (prefers-contrast: high) {
  .card {
    border: 2px solid var(--bs-border-color) !important;
  }
  
  .btn-outline-primary {
    border-width: 2px;
  }
}

// Reduced motion support
@media (prefers-reduced-motion: reduce) {
  * {
    animation-duration: 0.01ms !important;
    animation-iteration-count: 1 !important;
    transition-duration: 0.01ms !important;
  }
}
```

---
**Document Version**: 1.0  
**Last Updated**: January 9, 2026  
**Next Review**: Development Roadmap & Implementation Plan  