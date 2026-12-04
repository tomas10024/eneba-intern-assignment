/** Own simple icons. They are decoration: every one stands next to text or has a label on its button. */
type IconProps = { className?: string }

const svg = (className = 'size-5') => ({
  className,
  viewBox: '0 0 24 24',
  fill: 'none',
  stroke: 'currentColor',
  strokeWidth: 2,
  strokeLinecap: 'round' as const,
  strokeLinejoin: 'round' as const,
  'aria-hidden': true,
})

export const ChevronIcon = ({ className }: IconProps) => (
  <svg {...svg(className)}>
    <path d="m6 9 6 6 6-6" />
  </svg>
)

export const CloseIcon = ({ className }: IconProps) => (
  <svg {...svg(className)}>
    <path d="M6 6l12 12M18 6 6 18" />
  </svg>
)

export const CartIcon = ({ className }: IconProps) => (
  <svg {...svg(className)}>
    <path d="M3 4h2l2.4 11h10.2L20 8H6.2" />
    <circle cx="9" cy="19.5" r="1.5" />
    <circle cx="17" cy="19.5" r="1.5" />
  </svg>
)

export const GlobeIcon = ({ className }: IconProps) => (
  <svg {...svg(className)}>
    <circle cx="12" cy="12" r="9" />
    <path d="M3 12h18M12 3c2.5 2.7 3.5 5.7 3.5 9s-1 6.3-3.5 9c-2.5-2.7-3.5-5.7-3.5-9s1-6.3 3.5-9Z" />
  </svg>
)

export const MonitorIcon = ({ className }: IconProps) => (
  <svg {...svg(className)}>
    <rect x="3" y="4" width="18" height="12" rx="1" />
    <path d="M8 20h8M12 16v4" />
  </svg>
)

export const KeyIcon = ({ className }: IconProps) => (
  <svg {...svg(className)}>
    <circle cx="8" cy="15" r="4" />
    <path d="m11 12 9-9M16 7l3 3M14 9l2 2" />
  </svg>
)

export const RefundIcon = ({ className }: IconProps) => (
  <svg {...svg(className)}>
    <path d="M4 12a8 8 0 1 0 2.3-5.6L4 8.7" />
    <path d="M4 4v4.7h4.7" />
  </svg>
)

export const CheckIcon = ({ className }: IconProps) => (
  <svg {...svg(className)}>
    <path d="m5 12 4.5 4.5L19 7" />
  </svg>
)

export const FilterIcon = ({ className }: IconProps) => (
  <svg {...svg(className)}>
    <path d="M4 6h16M7 12h10M10 18h4" />
  </svg>
)

export const SearchIcon = ({ className }: IconProps) => (
  <svg {...svg(className)}>
    <circle cx="11" cy="11" r="7" />
    <path d="m20 20-4-4" />
  </svg>
)
