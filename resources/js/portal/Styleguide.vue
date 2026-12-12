<script setup lang="ts">
import { computed, ref } from 'vue'
import { useToast } from './ui/composables'
import { fakeSyncProvider, useSyncStore } from './core/sync-store'
import {
  AppShell, Avatar, BottomSheet, BottomTabs, Breadcrumb, Button, Callout, Card, Checkbox, Combobox,
  ConfirmDialog, ConflictCard, DataTable, DateInput, Drawer, EmptyState, FileUpload, FormField, HelpTip, IconButton,
  Input, InstallPrompt, MoneyInput, Modal, OfflineBanner, Pagination, PhoneInputValidated, PinPad,
  RadioCards, Select, SidebarNav, Skeleton, StatCard, StatusPill, Stepper, Switch, SyncBadge, Tabs,
  Textarea, Toast, TopBar, UpdatePrompt,
} from './ui/components'

const highContrast = ref(false)
const largeText = ref(false)
const selectedTab = ref('Overview')
const selectedRadio = ref('staff')
const sampleAmount = ref('150000')
const samplePhone = ref('0772 123 456')
const modalOpen = ref(false)
const sheetOpen = ref(false)
const drawerOpen = ref(false)
const confirmOpen = ref(false)
const currentPage = ref(1)
const { messages, show, dismiss, undo } = useToast()
const { snapshot } = useSyncStore()
const pageWidth = typeof globalThis.window === 'undefined' ? 360 : globalThis.window.innerWidth
const mobileWidth = ref(pageWidth < 768 ? 360 : pageWidth < 1024 ? 768 : 1280)
const viewportStyle = computed(() => ({ width: `${mobileWidth.value}px`, maxWidth: '100%' }))
const rows = [{ id: '1', name: 'Amina Akello', class: 'S.2 East', status: 'Present' }, { id: '2', name: 'Peter Ocen', class: 'S.3 West', status: 'Pending' }]
const columns = [{ key: 'name', label: 'Student' }, { key: 'class', label: 'Class' }, { key: 'status', label: 'Status' }]
function demoUndo() { show('Payment entry removed.', () => show('Payment restored.')) }
function setSync(state: 'offline' | 'syncing' | 'synced' | 'attention') { fakeSyncProvider.set({ state, waiting: state === 'offline' ? 12 : 0, needsHelp: state === 'attention' ? 3 : 0, lastSynced: '2 min ago' }) }
</script>

<template>
  <main
    class="kss-styleguide"
    :class="{ 'is-high-contrast': highContrast, 'is-large-text': largeText }"
  >
    <header class="sg-header">
      <div class="sg-header-inner">
        <div><span class="sg-eyebrow">Koreng Secondary School · UI library</span><h1>Design system</h1><p>Calm, clear, proud. A shared set of pieces for every school workflow.</p></div>
        <div class="sg-toggles">
          <Switch
            v-model="highContrast"
            label="High contrast"
          /><Switch
            v-model="largeText"
            label="Large text"
          />
        </div>
      </div>
    </header>
    <div class="sg-controls">
      <label>Preview width <select
        v-model.number="mobileWidth"
        class="kss-control"
      ><option :value="360">360 px · Mobile</option><option :value="768">768 px · Tablet</option><option :value="1280">1280 px · Desktop</option></select></label>
      <div class="sg-sync-buttons">
        <span>Sync preview:</span><button @click="setSync('offline')">
          Offline
        </button><button @click="setSync('syncing')">
          Syncing
        </button><button @click="setSync('synced')">
          Up to date
        </button><button @click="setSync('attention')">
          Needs attention
        </button>
      </div>
    </div>
    <AppShell
      class="sg-preview"
      :style="viewportStyle"
    >
      <SidebarNav />
      <div class="sg-preview-main">
        <TopBar title="Home" /><OfflineBanner :online="snapshot.state !== 'offline'" /><div class="sg-preview-content">
          <h2>Good morning, Amina</h2><p>Your school day at a glance.</p><div class="sg-stat-grid">
            <StatCard
              label="Students present"
              value="428"
              detail="Across 12 classes"
            /><StatCard
              label="Fees received"
              value="UGX 2,450,000"
              detail="Saved on this phone"
            />
          </div><BottomTabs />
        </div>
      </div>
    </AppShell>

    <div class="sg-content">
      <section class="sg-section">
        <div class="sg-section-heading">
          <span>01</span><div><h2>Actions and status</h2><p>Clear labels, visible states, comfortable touch targets.</p></div>
        </div><div class="sg-card">
          <h3>Buttons</h3><div class="sg-row">
            <Button>Save marks</Button><Button variant="secondary">
              View details
            </Button><Button variant="ghost">
              Cancel
            </Button><Button variant="danger">
              Remove student
            </Button><Button :loading="true">
              Saving
            </Button><IconButton label="More actions">
              •••
            </IconButton>
          </div><h3>Status</h3><div class="sg-row">
            <StatusPill
              label="Saved"
              tone="success"
            /><StatusPill
              label="Waiting to upload"
              tone="warning"
            /><StatusPill
              label="Needs attention"
              tone="danger"
            /><StatusPill
              label="Information"
              tone="info"
            /><SyncBadge
              :state="snapshot.state"
              :count="snapshot.state === 'attention' ? 3 : 12"
              time="2 min ago"
            />
          </div>
        </div>
      </section>
      <section class="sg-section">
        <div class="sg-section-heading">
          <span>02</span><div><h2>Forms</h2><p>Labels stay above the field. Errors say what to do next.</p></div>
        </div><div class="sg-grid-2">
          <Card>
            <FormField
              label="Full name"
              hint="Use the name on the school record."
              required
            >
              <Input
                model-value="Amina Akello"
                aria-label="Full name"
              />
            </FormField><FormField label="Notes">
              <Textarea
                model-value="Parent called this morning."
                aria-label="Notes"
              />
            </FormField><FormField label="Class">
              <Select
                aria-label="Class"
                :options="['S.1 East','S.2 East','S.3 West']"
              />
            </FormField><FormField label="Find a subject">
              <Combobox
                aria-label="Find a subject"
                :options="['Mathematics','English','Biology']"
              />
            </FormField><FormField label="Date">
              <DateInput />
            </FormField><FormField
              label="Phone number"
              hint="Use a Ugandan phone number."
            >
              <PhoneInputValidated v-model="samplePhone" />
            </FormField><FormField label="Payment amount">
              <MoneyInput v-model="sampleAmount" />
            </FormField><FormField label="Attachment">
              <FileUpload :queued="true" />
            </FormField><div class="sg-row">
              <Switch
                :model-value="true"
                label="Boarding student"
              /><Checkbox
                :model-value="true"
                label="I checked this record"
              /><HelpTip text="This choice can be changed later in Settings." />
            </div><RadioCards
              v-model="selectedRadio"
              :options="[{label:'Staff member',value:'staff',help:'For school staff'},{label:'Student',value:'student',help:'For learners'}]"
            />
          </Card><Card>
            <h3>Form guidance</h3><Callout
              title="Saved on this phone"
              tone="success"
            >
              Your changes will upload when you are online.
            </Callout><Callout
              title="Check this phone number"
              tone="warning"
            >
              Please enter a phone number like 0772 123 456.
            </Callout><Callout
              title="Could not save"
              tone="danger"
            >
              Check your details and try again.
            </Callout><Callout
              title="A little help"
              tone="info"
            >
              You can continue without a network connection.
            </Callout><p><Skeleton width="70%" /><Skeleton width="45%" /></p>
          </Card>
        </div>
      </section>
      <section class="sg-section">
        <div class="sg-section-heading">
          <span>03</span><div><h2>Lists and navigation</h2><p>Find, sort, select, and move through school records.</p></div>
        </div><Card>
          <Tabs
            v-model="selectedTab"
            :tabs="['Overview','Classes','Reports']"
          /><Breadcrumb :items="[{label:'Home',href:'#'},{label:'Students',href:'#'},{label:'S.2 East'}]" /><DataTable
            :rows="rows"
            :columns="columns"
            :search="true"
          /><Pagination
            v-model:page="currentPage"
            :pages="8"
          /><Stepper
            :steps="['Student details','Guardian','Review']"
            :current="1"
          />
        </Card><div class="sg-grid-2">
          <EmptyState
            title="No results yet"
            action="Add a result"
          /><div class="sg-card">
            <h3>Avatar and quick status</h3><div class="sg-row">
              <Avatar name="Amina Akello" /><Avatar name="Koreng Secondary School" /><StatusPill
                label="Class teacher"
                tone="info"
              />
            </div><h3>PIN pad</h3><PinPad model-value="12" />
          </div>
        </div>
      </section>
      <section class="sg-section">
        <div class="sg-section-heading">
          <span>04</span><div><h2>Sheets, prompts, and sync</h2><p>Dialogs keep the next action easy to understand.</p></div>
        </div><div class="sg-card">
          <div class="sg-row">
            <Button @click="modalOpen=true">
              Open dialog
            </Button><Button
              variant="secondary"
              @click="sheetOpen=true"
            >
              Open bottom sheet
            </Button><Button
              variant="secondary"
              @click="drawerOpen=true"
            >
              Open drawer
            </Button><Button
              variant="danger"
              @click="confirmOpen=true"
            >
              Remove a record
            </Button><Button @click="demoUndo">
              Show undo toast
            </Button>
          </div><Modal
            :open="modalOpen"
            title="Save these changes?"
            @close="modalOpen=false"
          >
            Your changes are saved on this device.
          </Modal><BottomSheet
            :open="sheetOpen"
            title="Choose an action"
            @close="sheetOpen=false"
          >
            This sheet fills the bottom of a small screen.
          </BottomSheet><Drawer
            :open="drawerOpen"
            title="More details"
            @close="drawerOpen=false"
          >
            Helpful details can sit here.
          </Drawer><ConfirmDialog
            :open="confirmOpen"
            item-name="Amina Akello"
            @close="confirmOpen=false"
            @confirm="confirmOpen=false"
          /><ConflictCard
            title="Marks changed on another device"
            detail="Choose which marks to keep."
          /><InstallPrompt :visible="true" /><UpdatePrompt :visible="true" /><Toast
            v-for="toast in messages"
            :key="toast.id"
            :message="toast.message"
            :undo="toast.undo ? () => undo(toast.id) : undefined"
            @click="dismiss(toast.id)"
          />
        </div>
      </section>
      <footer class="sg-footer">
        Koreng Secondary School · Unity Fosters Change
      </footer>
    </div>
  </main>
</template>

