import * as React from "react"
import { ResponsiveContainer } from "recharts"

import { cn } from "@/lib/utils"

export type ChartConfig = Record<
  string,
  { label?: React.ReactNode; color: string }
>

function ChartContainer({
  className,
  children,
  config,
  initialDimension = { width: 320, height: 200 },
  style,
  ...props
}: React.ComponentProps<"div"> & {
  config: ChartConfig
  children: React.ComponentProps<typeof ResponsiveContainer>["children"]
  initialDimension?: { width: number; height: number }
}) {
  const id = React.useId()
  const colors = Object.fromEntries(
    Object.entries(config).map(([key, item]) => [`--color-${key}`, item.color])
  ) as React.CSSProperties

  return (
    <div
      data-slot="chart"
      data-chart={`chart-${id.replace(/:/g, "")}`}
      className={cn(
        "flex aspect-video justify-center text-xs [&_.recharts-layer]:outline-hidden [&_.recharts-sector]:outline-hidden [&_.recharts-surface]:outline-hidden",
        className
      )}
      style={{ ...colors, ...style }}
      {...props}
    >
      <ResponsiveContainer initialDimension={initialDimension}>
        {children}
      </ResponsiveContainer>
    </div>
  )
}

export { ChartContainer }
