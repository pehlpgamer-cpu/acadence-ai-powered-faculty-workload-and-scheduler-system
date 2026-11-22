import { Link, type LinkProps } from '@tanstack/react-router'

type Props = {
  text?: string
  label: string
  to: NonNullable<LinkProps['to']>
}

/** "New to Acadence? Create an account" style line under an auth form. */
export function AuthFooterLink({ text, label, to }: Props) {
  return (
    <p className="text-center text-sm text-muted-foreground">
      {text}
      <Link className="font-medium text-foreground underline" to={to}>
        {label}
      </Link>
    </p>
  )
}
