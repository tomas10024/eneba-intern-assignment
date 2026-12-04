const steps = ['Cart', 'Payment', 'Get your product']

export function CheckoutSteps({ current }: { current: number }) {
  return (
    <ol className="mb-6 hidden items-center gap-3 md:flex">
      {steps.map((step, index) => (
        <li key={step} aria-current={index === current ? 'step' : undefined} className={`flex items-center gap-2 font-semibold ${index > current ? 'opacity-50' : ''}`}>
          <span
            aria-hidden="true"
            className={`flex size-7 items-center justify-center rounded-full border text-sm ${index === current ? 'border-region bg-region' : index < current ? 'border-region text-region' : 'border-text'}`}
          >
            {index < current ? '✓' : index + 1}
          </span>
          {step}
          {index < steps.length - 1 && <span aria-hidden="true" className="h-px w-12 bg-white/40" />}
        </li>
      ))}
    </ol>
  )
}
