import { useEffect } from 'react'

export function usePageTitle(title: string) {
  useEffect(() => {
    document.title = `${title} | Ameba`
    return () => {
      document.title = 'Ameba'
    }
  }, [title])
}
