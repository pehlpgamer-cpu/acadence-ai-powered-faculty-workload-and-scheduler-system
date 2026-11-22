import { useQuery } from '@tanstack/react-query'
import { useNavigate, useSearch } from '@tanstack/react-router'
import { useCan } from '#/hooks/use-auth'
import { Abilities } from '#/lib/auth'
import { academicTermsQueryOptions, defaultTerm } from '#/lib/academic-terms'

export function useAcademicTerms() {
  const canList = useCan(Abilities.ACADEMIC_TERMS_INDEX)
  return { canList, ...useQuery({ ...academicTermsQueryOptions(), enabled: canList }) }
}

/** The term chosen in the header (?term=), falling back to the default term. */
export function useSelectedTerm() {
  const { term } = useSearch({ from: '/_app' })
  const { data: terms = [], ...query } = useAcademicTerms()
  const selected = terms.find((t) => t.id === term) ?? defaultTerm(terms)
  return { ...query, terms, selected }
}

export function useSelectTerm() {
  const navigate = useNavigate()
  return (termId: string) =>
    void navigate({ to: '.', search: (prev) => ({ ...prev, term: termId }), replace: true })
}
