import type { ComponentProps } from "react"
import { CircleNotch } from "@phosphor-icons/react"
import { cn } from "cn"

function Spinner({ className, ...props }: ComponentProps<typeof CircleNotch>) {
  return (
    <CircleNotch
      data-slot="spinner"
      role="status"
      aria-label="Loading"
      className={cn("size-4 animate-spin", className)}
      {...props}
    />
  )
}

export { Spinner }
