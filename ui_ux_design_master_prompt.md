# UI/UX Design and Implementation Master Prompt

Act as a senior UI/UX designer and frontend design engineer. Design and implement a complete, modern, professional, visually consistent, and fully responsive user interface for the entire application.

## 1. Design Direction

Establish a cohesive visual identity that reflects the application's purpose, target audience, and professional use case.

Create a polished interface with:
- Modern and clean visual aesthetics
- Clear visual hierarchy
- Consistent spacing and alignment
- Balanced proportions and layouts
- Appropriate typography and readable text
- Carefully selected colors and contrast
- Subtle shadows, borders, and rounded corners
- Professional icons and visual elements
- Consistent styling throughout the application

Avoid generic AI-generated layouts, excessive gradients, unnecessary decorations, overcrowded interfaces, and inconsistent component styling.

## 2. Design System

Create a complete reusable design system before implementing individual pages.

Define:
- Primary, secondary, accent, background, surface, border, and semantic colors
- Typography scale, font weights, and line heights
- Spacing scale and layout proportions
- Border radii and shadow styles
- Icon sizes and usage conventions
- Button variants and sizes
- Input, select, textarea, and form styles
- Card, table, badge, modal, and dropdown styles
- Navigation and responsive breakpoints

Use design tokens or centralized CSS variables to maintain consistency and simplify future modifications.

## 3. Complete Application Layout

Design the entire application architecture visually, including:
- Landing and authentication pages
- Main application shell
- Sidebar or primary navigation
- Top navigation bar
- Page headers and breadcrumbs
- Main content areas
- Dashboard layouts
- Cards, tables, and data visualizations
- Forms and detail views
- Modal dialogs and confirmation prompts
- Notification panels
- Settings and profile pages
- Empty, loading, error, and success states

Every page must feel like part of the same application rather than a separately designed screen.

## 4. Navigation and User Experience

Create an intuitive navigation system with logical information architecture.

Ensure:
- Users can easily understand where they are.
- Navigation items clearly indicate active states.
- Related features are grouped logically.
- Important actions are easy to locate.
- Complex workflows are simplified.
- Forms have clear labels and helpful feedback.
- Destructive actions require confirmation.
- Success and failure states are communicated clearly.
- Users can navigate between related pages naturally.

Minimize unnecessary clicks and cognitive load.

## 5. Responsive Design

Implement responsive layouts for:
- Desktop computers
- Laptops
- Tablets
- Mobile devices

Use appropriate breakpoints and adaptive layouts.

Ensure:
- Sidebars collapse or transform appropriately.
- Tables adapt to smaller screens.
- Forms remain usable.
- Buttons and controls are touch-friendly.
- Content does not overflow.
- Typography and spacing adjust naturally.

Do not simply shrink the desktop interface to fit mobile screens.

## 6. Component Consistency

Build reusable UI components and apply them consistently throughout the application.

Components should include:
- Buttons
- Inputs
- Form controls
- Cards
- Tables
- Badges
- Navigation elements
- Modals
- Dropdowns
- Tooltips
- Alerts
- Notifications
- Pagination
- Tabs
- Search and filter controls

Avoid creating different visual styles for components that serve the same purpose.

## 7. Interaction Design and Microinteractions

Implement meaningful interactions and subtle transitions.

Include:
- Hover and focus states
- Active and selected states
- Smooth navigation transitions
- Dropdown and modal animations
- Button feedback
- Form validation feedback
- Loading indicators
- Skeleton loaders where appropriate
- Toast notifications
- Confirmation dialogs
- Expandable and collapsible elements

Animations should improve usability and remain subtle, fast, and purposeful.

Respect reduced-motion accessibility preferences.

## 8. Accessibility

Follow practical WCAG accessibility principles.

Implement:
- Sufficient color contrast
- Keyboard-accessible navigation
- Visible focus indicators
- Semantic HTML
- Proper form labels
- Accessible dialogs
- Appropriate ARIA attributes
- Screen-reader-friendly feedback
- Clear and understandable error messages

Do not rely solely on color to communicate status.

## 9. Visual Quality and Design Refinement

Ensure the final interface looks like a professionally designed and implemented product.

Pay attention to:
- Alignment
- Spacing consistency
- Content density
- Typography hierarchy
- Visual balance
- Responsive behavior
- Component proportions
- Information prioritization
- Consistency between pages

Avoid excessive whitespace, cramped content, oversized elements, inconsistent margins, and unnecessary visual clutter.

## 10. Design-to-Code Requirements

Translate the UI/UX design into actual working frontend code.

- Use reusable components and layouts.
- Centralize styles and design tokens.
- Maintain consistent styling across every page.
- Ensure every component works with the application's backend.
- Do not implement isolated mockup screens.
- Do not leave interactive elements nonfunctional.
- Ensure the design remains consistent when data changes.
- Use realistic sample data only when necessary.

## 11. Final UI/UX Quality Check

Before considering the application complete, review every page and verify:
- Design consistency
- Responsive layouts
- Navigation functionality
- Component behavior
- Visual hierarchy
- Accessibility
- Loading and error states
- Form usability
- Interaction feedback
- Overall user experience

Refine any inconsistent or poorly designed areas.

The final result should feel like a unified, production-quality web application with a carefully considered design system and seamless user experience.

## Final Design Principle

Design the application as a unified product, not a collection of screens. Establish the design system first, then apply it consistently across every page, component, workflow, and responsive breakpoint. Prioritize usability, visual hierarchy, consistency, accessibility, and functional interactions over decorative effects.
