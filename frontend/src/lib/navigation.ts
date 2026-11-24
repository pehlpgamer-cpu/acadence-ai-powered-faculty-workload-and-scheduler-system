import {
  CalendarBlank, ClockCounterClockwise, Robot, SlidersHorizontal,
  Books,
  SquaresFour,
  ShieldCheck,
  FileXls,
  Buildings,
  ChalkboardTeacher,
  Info,
  UsersThree,
  type Icon,
} from '@phosphor-icons/react'
import type { LinkProps } from '@tanstack/react-router'
import { Abilities, type Ability } from '#/lib/auth'

export type NavItem = {
  title: string
  to: NonNullable<LinkProps['to']>
  icon: Icon
  /** Hide the link unless the user holds this ability (or any of these). */
  ability?: Ability | readonly Ability[]
}

export type NavGroup = { label: string; items: NavItem[] }

/** Single source for the side nav. Add new pages here. */
export const navigation: NavGroup[] = [
  {
    label: 'Overview',
    items: [{ title: 'Dashboard', to: '/dashboard', icon: SquaresFour }],
  },
  {
    label: 'Workload',
    items: [
      { title: 'Calendar', to: '/manual-schedule', icon: CalendarBlank, ability: [Abilities.WORKLOAD_SCHEDULES_INDEX, Abilities.WORKLOAD_SCHEDULES_OWNER_INDEX] },
      { title: 'Generate Workload', to: '/generate-schedule', icon: Robot, ability: Abilities.SCHEDULE_GENERATION_RUN },
      { title: 'Versions', to: '/schedule-versions', icon: ClockCounterClockwise, ability: Abilities.SCHEDULE_VERSIONS_INDEX },
      {
        title: 'Exports',
        to: '/exports',
        icon: FileXls,
        ability: [
          Abilities.SCHEDULE_EXPORTS_FACULTY,
          Abilities.SCHEDULE_EXPORTS_OWNER_FACULTY,
          Abilities.SCHEDULE_EXPORTS_SECTIONS,
          Abilities.SCHEDULE_EXPORTS_COMPLETE,
        ],
      },
      { title: 'Workload Settings', to: '/scheduling-inputs', icon: SlidersHorizontal, ability: Abilities.SCHEDULING_INPUTS_VIEW },
    ],
  },
  {
    label: 'Campus',
    items: [
      {
        title: 'Buildings',
        to: '/buildings',
        icon: Buildings,
        ability: Abilities.BUILDINGS_INDEX,
      },
    ],
  },
  {
    label: 'Academics',
    items: [
      { title: 'Course Catalog', to: '/courses', icon: Books, ability: Abilities.COURSES_INDEX },
      { title: 'Curriculum', to: '/curriculum', icon: Books, ability: Abilities.PROGRAMS_INDEX },
      { title: 'Faculty Designations', to: '/faculty-designations', icon: UsersThree },
      {
        title: 'Sections',
        to: '/sections',
        icon: UsersThree,
        ability: Abilities.COLLEGE_SECTIONS_INDEX,
      },
      {
        title: 'Offerings',
        to: '/offerings',
        icon: ChalkboardTeacher,
        ability: Abilities.COURSE_OFFERINGS_INDEX,
      },
    ],
  },
  {
    label: 'Administration',
    items: [
      { title: 'Faculty Management', to: '/faculty-accounts', icon: UsersThree, ability: Abilities.USERS_INDEX },
      { title: 'Audit Log', to: '/audit-log', icon: ShieldCheck, ability: Abilities.AUDIT_LOGS_INDEX },
    ],
  },
  {
    label: 'Help',
    items: [{ title: 'About', to: '/about', icon: Info }],
  },
]

export const isActivePath = (pathname: string, to: string) =>
  pathname === to || pathname.startsWith(`${to}/`)
