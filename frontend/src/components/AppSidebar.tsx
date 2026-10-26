import {
  Sidebar,
  SidebarGroup,
} from "@/components/ui/sidebar"

import { 
  Input,
} from '@base-ui/react'

import { Button } from "./ui/button"
import { CircleQuestionMark } from "lucide-react"
 
export function AppSidebar() {
  return (
    <Sidebar>
      <SidebarGroup>
        <Button>
          <CircleQuestionMark/>
          Shadcn Button
        </Button>
        <Input className="border rounded-md pl-1.5 pr-1.5 border-black"/>
        <Button>
          <CircleQuestionMark/>
          Shadcn Button
        </Button>

      </SidebarGroup>
    </Sidebar>
  )
}