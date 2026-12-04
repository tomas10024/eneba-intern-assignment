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

export const GamepadIcon = ({ className }: IconProps) => (
  <svg {...svg(className)}>
    <path d="M7 8h10a4 4 0 0 1 4 4v1.5a3 3 0 0 1-5.3 1.9L14.5 14h-5l-1.2 1.4A3 3 0 0 1 3 13.5V12a4 4 0 0 1 4-4Z" />
    <path d="M8 10.5v3M6.5 12h3M15.5 11.5h.01M17.5 12.5h.01" />
  </svg>
)

export const PuzzleIcon = ({ className }: IconProps) => (
  <svg {...svg(className)}>
    <path d="M10 4a2 2 0 1 1 4 0v2h4v4h-2a2 2 0 1 0 0 4h2v4h-4v-2a2 2 0 1 0-4 0v2H6v-4H4a2 2 0 1 1 0-4h2V6h4Z" />
  </svg>
)

export const GiftIcon = ({ className }: IconProps) => (
  <svg {...svg(className)}>
    <rect x="3" y="8" width="18" height="4" />
    <path d="M5 12v8h14v-8M12 8v12M12 8c-1-3-5-4-5-1.5S10 8 12 8Zm0 0c1-3 5-4 5-1.5S14 8 12 8Z" />
  </svg>
)

export const TagIcon = ({ className }: IconProps) => (
  <svg {...svg(className)}>
    <path d="M3 12V4h8l10 10-8 8L3 12Z" />
    <circle cx="7.5" cy="8.5" r="1.5" />
  </svg>
)
