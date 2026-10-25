import { ResponsiveBar } from '@nivo/bar'

const data = [
    { month: 'Jan', sales: 120 },
    { month: 'Feb', sales: 180 },
    { month: 'Mar', sales: 150 },
    { month: 'Apr', sales: 240 },
    { month: 'May', sales: 200 },
]

export default function SalesChart() {
    return (
        <div style={{ height: 350 }}>
        <ResponsiveBar
            data={data}
            keys={['sales']}
            indexBy="month"
            margin={{
                top: 20,
                right: 20,
                bottom: 50,
                left: 60,
            }}
            padding={0.3}
            colors={{ scheme: 'nivo' }}
            axisBottom={{
                legend: 'Month',
                legendPosition: 'middle',
                legendOffset: 36,
            }}
            axisLeft={{
                legend: 'Sales',
                legendPosition: 'middle',
                legendOffset: -45,
            }}
            enableLabel={false}
        />
        </div>
    )
}

