import type { ComponentProps } from "react";
import { classNames } from "@/lib/class-names";

export function Container({ className, ...properties }: ComponentProps<"div">) {
  return <div className={classNames("mx-auto w-full max-w-6xl px-6", className)} {...properties} />;
}
