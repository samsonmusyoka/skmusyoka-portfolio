import type { SiteContent } from '../../data/content'

export type TabProps = {
  data: SiteContent
  update: (mutator: (current: SiteContent) => SiteContent) => void
}
