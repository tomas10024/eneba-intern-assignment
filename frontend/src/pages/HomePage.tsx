import { ErrorBox } from '../components/ErrorBox'
import { usePageTitle } from '../components/usePageTitle'
import { HomeSection } from '../features/home/HomeBlocks'
import { useHomeLayout } from '../features/home/useHome'

/** The blocks, their order and titles come from the server (decisions 47 and 133). */
export function HomePage() {
  usePageTitle('Game keys, DLC and gift cards')
  const layout = useHomeLayout()

  return (
    <>
      <h1 className="sr-only">Ameba: game keys, DLC and gift cards</h1>
      {layout.error && <ErrorBox error={layout.error} onRetry={() => void layout.refetch()} />}
      {!layout.data && !layout.error && <p role="status">Loading…</p>}
      {layout.data?.blocks.map((block, index) => (
        // Banners and shortcuts share the page colour, then the sections take turns like on Eneba.
        <HomeSection key={block.type} block={block} isBand={index >= 2 && index % 2 === 1} />
      ))}
    </>
  )
}
