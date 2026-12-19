import { startStimulusApp } from '@symfony/stimulus-bridge';

// Registers the Symfony UX controllers listed in controllers.json (the charts
// of symfony/ux-chartjs). The application has no Stimulus controller of its own
// yet: to add some, put them in assets/controllers/ and pass
// require.context('@symfony/stimulus-bridge/lazy-controller-loader!./controllers', true, /\.[jt]sx?$/)
// to startStimulusApp().
export const app = startStimulusApp();
