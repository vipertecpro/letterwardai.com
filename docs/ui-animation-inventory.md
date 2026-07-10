# Letterward AI Motion Inventory

The interface uses a small motion layer built on the MIT-licensed `motion` package. The application root enables user-preference reduced motion, and CSS animations are disabled under `prefers-reduced-motion: reduce`.

| Component | Purpose | Primary surfaces |
| --- | --- | --- |
| `FadeIn`, `Reveal`, `PageTransition` | Page and section entrances | Public pages, authentication, app layouts |
| `StaggerContainer`, `StaggerItem` | Sequenced list and card entrances | Pricing, project and admin collections |
| `AnimatedCounter`, `AnimatedProgress` | Metric and progress feedback | Usage, billing, workflow progress |
| `SpotlightCard`, `AnimatedBorder`, `FloatingCard` | Subtle interactive emphasis | Public marketing and selected cards |
| `MotionButton` | Press and hover feedback | Primary calls to action |
| `EmptyStateIllustration` | Lightweight empty-state feedback | Projects, billing, and administration |

All listed components are maintained in `resources/js/components/motion`. No paid or proprietary UI assets are included.
