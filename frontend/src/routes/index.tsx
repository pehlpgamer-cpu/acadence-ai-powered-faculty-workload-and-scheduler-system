import { createFileRoute } from '@tanstack/react-router'

import { ResponsiveBar } from '@nivo/bar'
import SalesChart from '#/components/SalesChart'

export const Route = createFileRoute('/')({ component: Home })



function Home() {
  const data = [
    {
      "country": "AD",
      "hot dog": 71,
      "burger": 173,
      "sandwich": 35,
      "kebab": 129,
      "fries": 72,
      "donut": 186
    },
    {
      "country": "AE",
      "hot dog": 187,
      "burger": 186,
      "sandwich": 121,
      "kebab": 126,
      "fries": 25,
      "donut": 10
    },
    {
      "country": "AF",
      "hot dog": 75,
      "burger": 181,
      "sandwich": 16,
      "kebab": 165,
      "fries": 57,
      "donut": 188
    },
    {
      "country": "AG",
      "hot dog": 114,
      "burger": 80,
      "sandwich": 96,
      "kebab": 144,
      "fries": 167,
      "donut": 100
    },
    {
      "country": "AI",
      "hot dog": 179,
      "burger": 159,
      "sandwich": 121,
      "kebab": 91,
      "fries": 130,
      "donut": 138
    },
    {
      "country": "AL",
      "hot dog": 47,
      "burger": 181,
      "sandwich": 195,
      "kebab": 195,
      "fries": 110,
      "donut": 37
    },
    {
      "country": "AM",
      "hot dog": 72,
      "burger": 142,
      "sandwich": 135,
      "kebab": 76,
      "fries": 42,
      "donut": 137
    }
  ]
  return (
    <div className="p-8 w-screen h-screen">
      <SalesChart/>
    </div>
  )
}
